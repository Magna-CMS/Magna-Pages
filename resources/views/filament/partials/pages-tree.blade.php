{{-- The site's pages as a tree. Drag a row onto another to nest it there,
     or onto the top-level strip to un-nest it; "Move" is the same thing
     without a mouse (and the way on touch screens, where HTML drag is
     absent). The server does the move, so a refused one — a page dropped
     inside its own subtree, a clashing URL — comes back as a notice. --}}
<div x-data="{ dragging: null, over: null }" class="flex flex-col gap-2">
    @if($movingPageId !== null)
        <div class="flex flex-wrap items-end gap-2 rounded-xl border border-primary-300 bg-primary-50 p-3 dark:border-primary-500/40 dark:bg-primary-500/10">
            <div>
                <label for="move-target" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Move under</label>
                <select id="move-target"
                        wire:model="moveTargetId"
                        class="w-80 rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white">
                    <option value="">Top level (no parent)</option>
                    @foreach($moveOptions as $optionId => $optionLabel)
                        <option value="{{ $optionId }}">{{ $optionLabel }}</option>
                    @endforeach
                </select>
            </div>
            <x-filament::button wire:click="confirmMove">Move</x-filament::button>
            <x-filament::button color="gray" wire:click="cancelMove">Cancel</x-filament::button>
        </div>
    @endif

    <div x-show="dragging !== null" x-cloak
         x-on:dragover.prevent="over = 'root'"
         x-on:dragleave="over = null"
         x-on:drop.prevent="$wire.movePage(dragging, null); dragging = null; over = null"
         :class="over === 'root' ? 'border-primary-500 bg-primary-50 dark:bg-primary-500/10' : 'border-gray-300 dark:border-white/20'"
         class="rounded-xl border-2 border-dashed px-4 py-3 text-center text-sm text-gray-600 dark:text-gray-300">
        Drop here to move to the top level
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-white/10">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-left dark:border-white/10">
                    <th class="px-4 py-2.5 font-medium text-gray-700 dark:text-gray-300">Title</th>
                    <th class="px-4 py-2.5 font-medium text-gray-700 dark:text-gray-300">Path</th>
                    <th class="px-4 py-2.5 font-medium text-gray-700 dark:text-gray-300">Status</th>
                    <th class="px-4 py-2.5 font-medium text-gray-700 dark:text-gray-300">Updated</th>
                    <th class="px-4 py-2.5"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($tree as $page)
                    <tr wire:key="tree-{{ $page['id'] }}"
                        draggable="true"
                        x-on:dragstart="dragging = @js($page['id']); $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', @js($page['id']))"
                        x-on:dragend="dragging = null; over = null"
                        x-on:dragover.prevent="over = @js($page['id'])"
                        x-on:drop.prevent="if (dragging !== null && dragging !== @js($page['id'])) { $wire.movePage(dragging, @js($page['id'])) } dragging = null; over = null"
                        :class="over === @js($page['id']) && dragging !== @js($page['id']) ? 'bg-primary-50 outline outline-2 outline-primary-500 dark:bg-primary-500/10' : ''"
                        class="cursor-grab border-b border-gray-100 last:border-0 dark:border-white/5">
                        <td class="py-2.5 pe-4 font-medium text-gray-900 dark:text-white"
                            style="padding-inline-start: {{ 1 + $page['depth'] * 1.5 }}rem">
                            @if($page['depth'] > 0)
                                <span class="text-gray-400" aria-hidden="true">↳</span>
                            @endif
                            {{ $page['title'] }}
                        </td>
                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400">/{{ $page['path'] }}</td>
                        <td class="px-4 py-2.5">
                            <x-filament::badge :color="$page['status'] === 'published' ? 'success' : 'gray'">
                                {{ $page['status'] }}
                            </x-filament::badge>
                            @if($page['pendingApproval'])
                                <x-filament::badge color="warning">review</x-filament::badge>
                            @endif
                            @if($page['settingsGroups'] !== [])
                                <x-filament::badge color="info"
                                                   title="This page overrides the theme: open the builder's page-settings tab to see or clear it.">
                                    {{ implode(' · ', $page['settingsGroups']) }}
                                </x-filament::badge>
                            @endif
                        </td>
                        <td class="px-4 py-2.5 text-gray-500 dark:text-gray-400">{{ $page['updated'] }}</td>
                        <td class="px-4 py-2.5">
                            <div class="flex justify-end gap-2">
                                <x-filament::button tag="a" size="sm" href="{{ $page['builderUrl'] }}">
                                    Open builder
                                </x-filament::button>
                                <x-filament::button tag="a" size="sm" color="gray" href="{{ $page['editUrl'] }}">
                                    Edit fields
                                </x-filament::button>
                                <x-filament::button size="sm" color="gray" wire:click="startMove('{{ $page['id'] }}')">
                                    Move
                                </x-filament::button>
                                @if($page['viewUrl'] !== null)
                                    <x-filament::button tag="a" size="sm" color="gray"
                                                        href="{{ $page['viewUrl'] }}" target="_blank">
                                        View
                                    </x-filament::button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                            No pages yet — give one a title above and open the builder.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
