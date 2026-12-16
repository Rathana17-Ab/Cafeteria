import re

with open("Prototype/admin_operations_dashboard.html", "r", encoding="utf-8") as f:
    html = f.read()

# Swap emojis to SVGs (as requested "keep apply the icon instead of the emoji")
emojis = {
    '👤': '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>',
    '🍳': '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
    '📺': '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>',
    '⚙️': '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
    '⚡': '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
    '📊': '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
    '🔔': '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>',
    '🔥': '<svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M12.395 2.553a1 1 0 00-1.45-.385c-.345.23-.614.558-.822.88-.214.33-.403.713-.57 1.116-.334.804-.614 1.768-.84 2.734a31.365 31.365 0 00-.613 3.58 2.64 2.64 0 01-.945-1.067c-.328-.68-.398-1.534-.398-2.654A1 1 0 005.05 6.05 6.981 6.981 0 003 11a7 7 0 1011.95-4.95c-.592-.591-.98-.985-1.348-1.467-.363-.476-.724-1.063-1.207-2.03zM12.12 15.12A3 3 0 017 13s.879.5 2.5.5c0-1 .5-4 1.25-4.5.5 1 .786 1.293 1.371 1.879A2.99 2.99 0 0113 13a2.99 2.99 0 01-.879 2.121z" clip-rule="evenodd" /></svg>',
    '✔️': '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
}

for emoji, svg in emojis.items():
    html = html.replace(emoji, svg)

# Inject dynamic blade syntax instead of hardcoded DOM for orders.
# Wait, let's keep it simple. We will replace the entire order-list div's inner HTML.
order_list_regex = r'<div class="order-list" id="orderListContainer">.*?(?=</div>\s*</div>\s*<!-- Sidebar Widgets -->)'
order_list_blade = """<div class="order-list" id="orderListContainer">
            @foreach($recentOrders as $order)
                @php
                    $statusVal = match($order->status->value) {
                        'pending' => 'pending',
                        'preparing' => 'preparing',
                        'ready' => 'ready',
                        'completed', 'cancelled' => 'completed',
                        default => 'pending'
                    };
                    $pickupSlotClass = match($statusVal) {
                        'pending' => 'slot-urgent',
                        'preparing' => 'slot-normal',
                        'ready' => 'slot-ready',
                        default => 'slot-normal'
                    };
                @endphp
                <div class="order-card status-{{ $statusVal }}" data-status="{{ $statusVal }}" data-id="{{ $order->id }}" data-name="{{ $order->user->name ?? 'Guest' }}" data-price="{{ $order->total_amount }}">
                    <div class="order-meta">
                        <div class="order-num">#{{ $order->reference_no ?? $order->id }}</div>
                        <div class="pickup-slot {{ $pickupSlotClass }}">
                            {{ $statusVal === 'ready' ? 'Ready at Counter' : ($statusVal === 'completed' ? 'Picked Up' : 'Queue') }}
                        </div>
                    </div>

                    <div class="order-customer">
                        <div class="customer-name">
                            {{ $order->user->name ?? 'Customer' }}
                            <span style="font-weight: 400; color: var(--text-dim); font-size: 0.75rem;">(ID: USEA-{{ str_pad($order->user_id ?? 1, 4, '0', STR_PAD_LEFT) }})</span>
                        </div>
                        <div class="customer-details">
                            {{ $order->counter?->name ?? 'Main Counter' }} • Paid via <strong>{{ $order->user?->wallet ? 'Campus Wallet' : 'KHQR / Cash' }}</strong>
                        </div>
                        <div class="order-items-preview">
                            @foreach($order->items as $item)
                                <span class="item-tag">{{ $item->quantity }}x {{ $item->menuItem->name ?? 'Dish' }}</span>
                            @endforeach
                        </div>
                    </div>

                    <div class="order-price-status">
                        <div class="order-total" data-base="{{ $order->total_amount }}">{{ $order->formatted_total }}</div>
                        @if($statusVal === 'pending')
                            <span class="badge badge-pending">● Pending</span>
                        @elseif($statusVal === 'preparing')
                            <span class="badge badge-preparing">● Cooking</span>
                        @elseif($statusVal === 'ready')
                            <span class="badge badge-ready">● Ready</span>
                        @else
                            <span class="badge badge-completed">✔ Completed</span>
                        @endif
                        <div class="order-actions">
                            @if($statusVal === 'pending')
                                <button class="btn btn-primary btn-sm" onclick="advanceOrderStatus({{ $order->id }}, 'preparing')">Start Prep</button>
                            @elseif($statusVal === 'preparing')
                                <button class="btn btn-secondary btn-sm" style="background: rgba(16, 185, 129, 0.2); color: #34d399; border-color: rgba(16, 185, 129, 0.3);" onclick="advanceOrderStatus({{ $order->id }}, 'ready')">Mark Ready</button>
                            @elseif($statusVal === 'ready')
                                <button class="btn btn-secondary btn-sm" onclick="advanceOrderStatus({{ $order->id }}, 'completed')">Hand Over</button>
                            @else
                                <span style="font-size: 0.75rem; color: var(--text-dim);">Completed</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
          """

html = re.sub(order_list_regex, order_list_blade, html, flags=re.DOTALL)

# Let's replace the KPI data with Blade variables.
html = html.replace('>$1,840.50<', '>{{\\App\\Support\\Money::format($stats[\'today_revenue\'])}}<')
html = html.replace('>18<', '>{{$orderStatuses->sum()}}<')

with open("resources/views/admin/dashboard.blade.php", "w", encoding="utf-8") as f:
    f.write(html)

print("Done generating standalone prototype Blade view.")
