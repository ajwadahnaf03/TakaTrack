{{-- Coloured icon of a category. A subcategory uses the icon of its main category. Usage: ['category' => $category] --}}
@php
    [$icon, $tone] = match (($category?->parent ?? $category)?->name) {
        'Food' => ['food', 'orange'],
        'Transport' => ['transport', 'blue'],
        'Housing' => ['housing', 'violet'],
        'Education', 'Tuition income' => ['education', 'teal'],
        'Mobile & Internet' => ['mobile', 'blue'],
        'Health' => ['health', 'pink'],
        'Shopping' => ['shopping', 'pink'],
        'Entertainment' => ['entertainment', 'violet'],
        'Allowance' => ['cash', 'teal'],
        'Salary' => ['salary', 'teal'],
        'Freelance' => ['freelance', 'blue'],
        'Scholarship' => ['award', 'orange'],
        'Gift' => ['gift', 'pink'],
        default => ['tag', 'grey'],
    };
@endphp
<span class="chip {{ $tone }}">@include('partials.icon', ['name' => $icon])</span>
