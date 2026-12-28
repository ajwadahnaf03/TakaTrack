<?php

namespace App\Http\Controllers;

use App\Http\Requests\RestoreBackupRequest;
use App\Services\BackupService;
use App\Services\InvalidBackupException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * R18 (F18): users download their transactions as CSV, and create or restore a backup.
 */
class BackupController extends Controller
{
    public function __construct(private BackupService $backups) {}

    public function index(Request $request): View
    {
        return view('settings.backup', ['count' => $request->user()->transactions()->count()]);
    }

    public function csv(Request $request): StreamedResponse
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ], ['to.after_or_equal' => 'The end date must be after the start date.']);

        return response()->streamDownload(function () use ($request, $data) {
            $this->backups->exportCsv($request->user(), fopen('php://output', 'w'), $data['from'] ?? null, $data['to'] ?? null);
        }, 'TakaTrack-transactions-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function download(Request $request): StreamedResponse
    {
        $backup = $this->backups->createBackup($request->user());

        return response()->streamDownload(function () use ($backup) {
            echo json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }, 'TakaTrack-backup-'.now()->toDateString().'.json', ['Content-Type' => 'application/json']);
    }

    public function restore(RestoreBackupRequest $request): RedirectResponse
    {
        try {
            $counts = $this->backups->restore($request->user(), $request->file('backup')->get());
        } catch (InvalidBackupException $e) {
            return back()->withErrors(['backup' => $e->getMessage().' Nothing was changed.']);
        } catch (QueryException $e) {
            report($e);

            return back()->withErrors(['backup' => 'The backup file has values that cannot be saved. Nothing was changed.']);
        }

        return redirect()->route('backup.index')->with('success',
            "Backup restored: {$counts['accounts']} ".str('account')->plural($counts['accounts'])
            ." and {$counts['transactions']} ".str('transaction')->plural($counts['transactions']).'.');
    }
}
