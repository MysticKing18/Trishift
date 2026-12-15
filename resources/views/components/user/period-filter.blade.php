@props(['label' => 'Payment date', 'target' => 'payments', 'selected' => request('period', 'today')])

<form method="GET" action="{{ url()->current() }}" class="ts-user-period-filter" data-period-filter data-filter-target="{{ $target }}">
    <label for="{{ $target }}-period">{{ $label }}</label>
    <select id="{{ $target }}-period" name="period">
        <option value="today" @selected($selected === 'today')>Today ({{ now('Asia/Manila')->format('d M Y') }})</option>
        <option value="week" @selected($selected === 'week')>Last 7 days</option>
        <option value="month" @selected($selected === 'month')>This month</option>
        <option value="all" @selected($selected === 'all')>All records</option>
    </select>
    <button class="ts-user-button" type="submit">Show</button>
</form>
