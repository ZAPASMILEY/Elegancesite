<div class="space-y-6">

    @if($feedbackMessage !== '')
        <div class="px-4 py-3 rounded border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs flex items-center justify-between">
            <span>{{ $feedbackMessage }}</span>
            <button type="button" wire:click="$set('feedbackMessage', '')" class="font-semibold hover:underline">Fermer</button>
        </div>
    @endif

    {{-- Indicateurs rapides --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">Commandes totales</p>
            <p class="text-2xl font-serif text-stone-900 mt-1">{{ $stats['orders_count'] }}</p>
        </div>
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">Commandes en attente</p>
            <p class="text-2xl font-serif text-[#C5A059] mt-1">{{ $stats['pending_orders'] }}</p>
        </div>
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">RDV essayage</p>
            <p class="text-2xl font-serif text-stone-900 mt-1">{{ $stats['appointments_count'] }}</p>
        </div>
        <div class="bg-white border border-stone-200 p-4">
            <p class="text-[10px] uppercase tracking-wider text-stone-400">RDV à confirmer</p>
            <p class="text-2xl font-serif text-[#C5A059] mt-1">{{ $stats['pending_appointments'] }}</p>
        </div>
    </div>

    {{-- Barre d'onglets + recherche --}}
    <div class="bg-white border border-stone-200 p-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="flex items-center gap-2">
            <button type="button" wire:click="setTab('orders')"
                    class="px-4 py-2 text-xs uppercase tracking-wider font-semibold transition {{ $tab === 'orders' ? 'bg-[#1A1A1A] text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                Commandes ({{ $stats['orders_count'] }})
            </button>
            <button type="button" wire:click="setTab('appointments')"
                    class="px-4 py-2 text-xs uppercase tracking-wider font-semibold transition {{ $tab === 'appointments' ? 'bg-[#1A1A1A] text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                Rendez-vous ({{ $stats['appointments_count'] }})
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <input type="text" wire:model.live.debounce.300ms="search"
                   placeholder="Rechercher réf., cliente, téléphone..."
                   class="border border-stone-200 px-3 py-2 text-xs w-60 focus:outline-none focus:border-[#C5A059]">

            @if($tab === 'orders')
                <select wire:model.live="orderStatusFilter"
                        class="border border-stone-200 px-3 py-2 text-xs bg-white focus:outline-none focus:border-[#C5A059]">
                    <option value="all">Tous les statuts</option>
                    <option value="pending">En attente</option>
                    <option value="confirmed">Confirmée</option>
                    <option value="completed">Terminée</option>
                    <option value="cancelled">Annulée</option>
                </select>
            @else
                <select wire:model.live="appointmentStatusFilter"
                        class="border border-stone-200 px-3 py-2 text-xs bg-white focus:outline-none focus:border-[#C5A059]">
                    <option value="all">Tous les RDV</option>
                    <option value="pending">En attente</option>
                    <option value="confirmed">Confirmé</option>
                    <option value="cancelled">Annulé</option>
                </select>
            @endif
        </div>
    </div>

    {{-- Onglet Commandes --}}
    @if($tab === 'orders')
        <div class="bg-white border border-stone-200 overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-stone-200 bg-[#FAF8F5] text-[10px] uppercase tracking-wider text-stone-500">
                        <th class="py-3 px-4">Référence</th>
                        <th class="py-3 px-4">Cliente</th>
                        <th class="py-3 px-4">Total</th>
                        <th class="py-3 px-4">Paiement</th>
                        <th class="py-3 px-4">Statut</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($orders as $order)
                        @php
                            $phoneDigits = preg_replace('/[^0-9]/', '', (string) $order->customer_phone);
                        @endphp
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3.5 px-4 font-mono font-semibold text-stone-900">
                                {{ $order->order_number }}
                                <div class="text-[10px] font-sans font-normal text-stone-400">
                                    {{ $order->created_at?->format('d/m/Y H:i') }}
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-stone-900">{{ $order->customer_name }}</div>
                                <div class="text-stone-500">{{ $order->customer_phone }}</div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-stone-900 whitespace-nowrap">
                                {{ number_format((float) $order->total_amount, 0, ',', ' ') }} {{ $currency }}
                                @if((float) $order->deposit_total > 0)
                                    <div class="text-[10px] text-stone-400">
                                        Caution : {{ number_format((float) $order->deposit_total, 0, ',', ' ') }}
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <select wire:change="updatePaymentStatus({{ $order->id }}, $event.target.value)"
                                        class="border border-stone-200 px-2 py-1 text-[11px] bg-white rounded">
                                    <option value="pending" @selected($order->payment_status === 'pending')>En attente</option>
                                    <option value="partial" @selected($order->payment_status === 'partial')>Acompte</option>
                                    <option value="paid" @selected($order->payment_status === 'paid')>Payé</option>
                                    <option value="refunded" @selected($order->payment_status === 'refunded')>Remboursé</option>
                                </select>
                            </td>
                            <td class="py-3.5 px-4">
                                <select wire:change="updateOrderStatus({{ $order->id }}, $event.target.value)"
                                        class="border border-stone-200 px-2 py-1 text-[11px] bg-white rounded">
                                    <option value="pending" @selected($order->status === 'pending')>En attente</option>
                                    <option value="confirmed" @selected($order->status === 'confirmed')>Confirmée</option>
                                    <option value="completed" @selected($order->status === 'completed')>Terminée</option>
                                    <option value="cancelled" @selected($order->status === 'cancelled')>Annulée</option>
                                </select>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                <button type="button" wire:click="toggleOrderDetails({{ $order->id }})"
                                        class="px-2.5 py-1 border border-stone-300 text-stone-700 hover:bg-stone-100 rounded text-[11px]">
                                    {{ $expandedOrderId === $order->id ? 'Masquer' : 'Articles (' . $order->items->count() . ')' }}
                                </button>
                                @if($phoneDigits !== '')
                                    <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener"
                                       class="inline-block px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[11px]">
                                        WhatsApp
                                    </a>
                                @endif
                            </td>
                        </tr>

                        @if($expandedOrderId === $order->id)
                            <tr class="bg-[#FAF8F5]">
                                <td colspan="6" class="px-6 py-4 space-y-2">
                                    <p class="text-[11px] text-stone-600">
                                        <strong>Adresse / Retrait :</strong> {{ $order->shipping_address ?: '—' }}
                                        @if($order->notes)
                                            <span class="ml-4"><strong>Notes :</strong> {{ $order->notes }}</span>
                                        @endif
                                    </p>
                                    <ul class="divide-y divide-stone-200/70 border border-stone-200 bg-white rounded">
                                        @foreach($order->items as $item)
                                            <li class="px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                                <div>
                                                    <span class="font-semibold text-stone-900">{{ $item->product_name }}</span>
                                                    <span class="text-stone-500">
                                                        × {{ $item->quantity }} · {{ $item->mode === 'rent' ? 'Location' : 'Achat' }}
                                                        @if($item->size) · Taille {{ $item->size }} @endif
                                                        @if($item->color) · {{ $item->color }} @endif
                                                    </span>
                                                </div>
                                                <span class="font-medium text-stone-800">
                                                    {{ number_format((float) $item->total_price, 0, ',', ' ') }} {{ $currency }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-stone-400">
                                Aucune commande enregistrée pour le moment.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $orders->links() }}
        </div>
    @endif

    {{-- Onglet Rendez-vous --}}
    @if($tab === 'appointments')
        <div class="bg-white border border-stone-200 overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-stone-200 bg-[#FAF8F5] text-[10px] uppercase tracking-wider text-stone-500">
                        <th class="py-3 px-4">Date &amp; Heure</th>
                        <th class="py-3 px-4">Cliente</th>
                        <th class="py-3 px-4">Modèle</th>
                        <th class="py-3 px-4">Statut</th>
                        <th class="py-3 px-4 text-right">Contact</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($appointments as $appointment)
                        @php
                            $phoneDigits = preg_replace('/[^0-9]/', '', (string) $appointment->customer_phone);
                        @endphp
                        <tr class="hover:bg-stone-50/70">
                            <td class="py-3.5 px-4 font-medium text-stone-900 whitespace-nowrap">
                                {{ $appointment->appointment_date?->format('d/m/Y') }}
                                @if($appointment->appointment_time)
                                    <span class="text-stone-500">· {{ $appointment->appointment_time }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-medium text-stone-900">{{ $appointment->customer_name }}</div>
                                <div class="text-stone-500">{{ $appointment->customer_phone }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-stone-700">
                                {{ $appointment->product?->name ?? 'Essayage showroom' }}
                                @if($appointment->notes)
                                    <div class="text-[11px] text-stone-400">{{ $appointment->notes }}</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <select wire:change="updateAppointmentStatus({{ $appointment->id }}, $event.target.value)"
                                        class="border border-stone-200 px-2 py-1 text-[11px] bg-white rounded">
                                    <option value="pending" @selected($appointment->status === 'pending')>En attente</option>
                                    <option value="confirmed" @selected($appointment->status === 'confirmed')>Confirmé</option>
                                    <option value="cancelled" @selected($appointment->status === 'cancelled')>Annulé</option>
                                </select>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($phoneDigits !== '')
                                    <a href="https://wa.me/{{ $phoneDigits }}" target="_blank" rel="noopener"
                                       class="inline-block px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[11px]">
                                        WhatsApp
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-stone-400">
                                Aucun rendez-vous d'essayage enregistré.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-2">
            {{ $appointments->links() }}
        </div>
    @endif

</div>
