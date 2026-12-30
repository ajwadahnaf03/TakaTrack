{{-- Round picture with the first letter of a name. The same name always gets the same colour. Usage: ['name' => 'Rahim'] --}}
<span class="avatar {{ ['orange', 'blue', 'violet', 'teal', 'pink'][crc32($name) % 5] }}" aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
