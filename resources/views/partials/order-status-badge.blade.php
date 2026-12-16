{{--
    A single order's status as a pill.

    Kept as its own partial because the status appears in the admin list, the
    counter queue and the student's order pages, and each of them previously
    spelled out its own colour classes.
--}}
<span class="status-badge status-{{ $order->status->value }}">
    {{ $order->status->label() }}
</span>
