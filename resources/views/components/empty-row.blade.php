{{-- The row a table shows when it has nothing to list. --}}
@props(['colspan'])
<tr>
    <td colspan="{{ $colspan }}" {{ $attributes->class('text-center text-muted') }}>{{ $slot }}</td>
</tr>
