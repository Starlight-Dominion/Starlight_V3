<script>
    import { fade, slide } from 'svelte/transition';
    import { game, resources } from '../stores/gameStore.svelte.js';
    import AiAdvisor from '../components/AiAdvisor.svelte';

    let { players = [], pagination = { total: 0, page: 1, limit: 10 } } = $props();
    let targets = $derived(players);
    
    // Persistent Intelligence logic (SDO Recon System)
    const savedIntel = $state(JSON.parse(typeof localStorage !== 'undefined' ? localStorage.getItem('shadow_intel') || '{}' : '{}'));

    let inlineTurns = $state({});
    let loading = $state(false);
    let selectedTargetId = $state(null);
    let message = $state(null);

    const totalItems = $derived(pagination.total || 0);
    const currentPage = $derived(pagination.page || 1);
    const currentLimit = $derived(pagination.limit || 10);
    const lastPage = $derived(Math.max(1, Math.ceil(totalItems / currentLimit)));

    $effect(() => {
        if (typeof localStorage !== 'undefined') {
            const savedLimit = localStorage.getItem('sdo_list_limit');
            const params = new URLSearchParams(window.location.search);
            const hasLimitInUrl = params.has('limit');
            
            if (savedLimit && !hasLimitInUrl) {
                params.set('page', '1');
                params.set('limit', savedLimit);
                window.location.href = `${window.location.pathname}?${params.toString()}`;
            }
        }
    });

    function changePage(p) {
        if (p < 1 || p > lastPage) return;
        const params = new URLSearchParams(window.location.search);
        params.set('page', p.toString());
        window.location.href = `${window.location.pathname}?${params.toString()}`;
    }

    function changeLimit(limit) {
        if (typeof localStorage !== 'undefined') {
            localStorage.setItem('sdo_list_limit', limit.toString());
        }
        const params = new URLSearchParams(window.location.search);
        params.set('page', '1');
        params.set('limit', limit.toString());
        window.location.href = `${window.location.pathname}?${params.toString()}`;
    }

    function getIntel(kingdomId) {
        return savedIntel[kingdomId] || null;
    }

    $effect(() => {
        targets.forEach(p => {
            if (inlineTurns[p.kingdom_id] === undefined) {
                inlineTurns[p.kingdom_id] = resources.turns > 0 ? 1 : 0;
            } else if (resources.turns > 0 && inlineTurns[p.kingdom_id] === 0) {
                inlineTurns[p.kingdom_id] = 1;
            } else if (resources.turns === 0) {
                inlineTurns[p.kingdom_id] = 0;
            }
        });
    });

    async function handleInlineAttack(player) {
        const turns = inlineTurns[player.kingdom_id] || 1;
        if (loading || resources.turns < turns) return;

        loading = true;
        selectedTargetId = player.kingdom_id;
        message = null;
        
        try {
            const formData = new FormData();
            formData.append('target_id', player.kingdom_id);
            formData.append('turns', turns);
            formData.append('_csrf', game.csrf);

            const response = await fetch('/combat/battlefield/attack', {
                method: 'POST',
                body: formData,
                headers: { 'Accept': 'application/json' }
            });

            const result = await response.json();

            if (result.success) {
                // Redirect to the battle report page
                window.location.href = `/combat/battlefield/report/${result.battle_id}`;
            } else {
                message = { success: false, message: result.message || 'Assault failed.' };
            }
        } catch (error) {
            message = { success: false, message: 'Neural link unstable. Assault aborted.' };
        } finally {
            loading = false;
            selectedTargetId = null;
        }
    }

    function formatNumber(num) {
        return new Intl.NumberFormat().format(num);
    }
</script>

<div in:fade class="grid grid-cols-1 lg:grid-cols-4 gap-6 pb-24">
    
    <!-- MAIN TARGET LIST -->
    <main class="lg:col-span-3 space-y-4">
        
        <header class="bg-gray-900/60 border border-white/5 rounded-lg p-6 backdrop-blur-md relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
                <span class="text-6xl font-title font-black text-white italic">COMBAT_NET</span>
            </div>
            <div class="relative z-10">
                <h1 class="text-3xl font-title font-black text-white uppercase tracking-tighter text-shadow-glow">Targeting Array</h1>
                <p class="text-cyan-500/60 text-[9px] font-bold uppercase tracking-[4px] mt-1 italic">Active sectors detected within operational range.</p>
            </div>
        </header>

        {#if message}
            <div in:slide class="p-3 rounded border text-[10px] font-black uppercase text-center {message.success ? 'bg-cyan-950/40 border-cyan-500/50 text-cyan-400' : 'bg-red-950/40 border-red-500/50 text-red-500'}">
                {message.message}
            </div>
        {/if}

        <div class="bg-gray-900/40 border border-white/5 rounded-lg overflow-hidden backdrop-blur-sm shadow-2xl">
            <div class="overflow-x-auto">
                <table class="w-full text-left font-mono text-[11px]">
                    <thead class="bg-black/40 text-gray-500 uppercase">
                        <tr>
                            <th class="px-6 py-4 font-black tracking-widest">Sector</th>
                            <th class="px-6 py-4 font-black tracking-widest">Profile</th>
                            <th class="px-6 py-4 text-center font-black tracking-widest">Intel</th>
                            <th class="px-6 py-4 text-right font-black tracking-widest">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        {#each targets as player}
                            <tr class="hover:bg-cyan-500/5 transition-colors group">
                                <td class="px-6 py-6">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded bg-black/60 border border-white/10 flex items-center justify-center text-cyan-400 font-title font-black">
                                            #{player.kingdom_id}
                                        </div>
                                        <span class="text-white font-title font-black text-sm uppercase group-hover:text-cyan-400 transition-colors">{player.name}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-6">
                                    <span class="text-[10px] text-gray-400 uppercase font-black">LVL {player.level} &bull; {player.race}</span>
                                </td>
                                <td class="px-6 py-6 text-center">
                                    {#if getIntel(player.kingdom_id)}
                                        <div class="flex justify-center gap-4 text-[10px]">
                                            <span class="text-white font-bold">{formatNumber(getIntel(player.kingdom_id).total_army)} <span class="text-[8px] text-gray-600">UNIT</span></span>
                                            <span class="text-cyan-500 font-bold">{formatNumber(getIntel(player.kingdom_id).gold)} <span class="text-[8px] text-cyan-900">CP</span></span>
                                        </div>
                                    {:else}
                                        <span class="text-[9px] text-gray-700 uppercase italic">RECON_REQUIRED</span>
                                    {/if}
                                </td>
                                <td class="px-6 py-6 text-right">
                                    <div class="flex items-center justify-end gap-3" onclick={(e) => e.stopPropagation()}>
                                        <select 
                                            bind:value={inlineTurns[player.kingdom_id]}
                                            disabled={resources.turns <= 0}
                                            class="bg-black/60 border border-white/10 rounded px-2 py-1.5 font-mono font-bold text-white text-xs cursor-pointer focus:outline-none focus:ring-1 focus:ring-cyan-500 disabled:opacity-40 disabled:cursor-not-allowed"
                                        >
                                            {#if resources.turns <= 0}
                                                <option value={0}>0 T</option>
                                            {:else}
                                                {#each Array.from({ length: Math.min(10, resources.turns) }, (_, i) => i + 1) as t}
                                                    <option value={t}>{t} T</option>
                                                {/each}
                                            {/if}
                                        </select>
                                        <button 
                                            class="bg-red-950/40 hover:bg-red-900/60 border border-red-500/40 text-red-400 hover:text-white font-title font-black px-4 py-1.5 rounded uppercase text-[9px] tracking-[2px] transition-all disabled:opacity-20 disabled:cursor-not-allowed shadow-[0_0_10px_rgba(239,68,68,0.1)]"
                                            disabled={loading || resources.turns <= 0 || (inlineTurns[player.kingdom_id] || 1) > resources.turns}
                                            onclick={() => handleInlineAttack(player)}
                                        >
                                            {loading && selectedTargetId === player.kingdom_id ? 'Striking...' : 'Strike'}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        {/each}
                    </tbody>
                </table>
            </div>

            <!-- Pagination Footer -->
            <footer class="px-6 py-4 bg-black/45 border-t border-white/5 flex flex-col sm:flex-row justify-between items-center gap-4">
                <div class="text-[9px] font-black text-gray-600 uppercase tracking-widest">
                    Sectors: {totalItems.toLocaleString()} &bull; Page {currentPage} / {lastPage}
                </div>
                <div class="flex items-center gap-6">
                    <div class="flex items-center gap-2">
                        <span class="text-[8px] font-black text-gray-600 uppercase tracking-widest">Show:</span>
                        <select 
                            value={currentLimit} 
                            onchange={(e) => changeLimit(Number(e.target.value))} 
                            class="bg-black/60 border border-white/10 rounded px-2 py-1.5 text-[9px] font-black text-cyan-400 font-mono focus:outline-none focus:border-cyan-500 transition-all cursor-pointer"
                        >
                            <option value={10}>10</option>
                            <option value={20}>20</option>
                            <option value={50}>50</option>
                        </select>
                    </div>
                    <div class="flex gap-3">
                        <button 
                            onclick={() => changePage(currentPage - 1)} 
                            disabled={currentPage <= 1} 
                            class="px-4 py-2 bg-white/5 border border-white/10 text-[9px] font-black uppercase text-gray-400 rounded-xl hover:bg-cyan-600 hover:text-white transition-all disabled:opacity-10"
                        >
                            Previous
                        </button>
                        <button 
                            onclick={() => changePage(currentPage + 1)} 
                            disabled={currentPage >= lastPage} 
                            class="px-4 py-2 bg-white/5 border border-white/10 text-[9px] font-black uppercase text-gray-400 rounded-xl hover:bg-cyan-600 hover:text-white transition-all disabled:opacity-10"
                        >
                            Next
                        </button>
                    </div>
                </div>
            </footer>
        </div>

    </main>

    <!-- SIDEBAR CONTROLS -->
    <aside class="lg:col-span-1 space-y-4">
        
        <AiAdvisor />

        <div class="bg-gray-900/60 border border-cyan-500/20 rounded-lg p-5 backdrop-blur-md shadow-2xl space-y-6">
            <header class="border-b border-white/5 pb-2">
                <h3 class="font-title text-cyan-400 uppercase text-[10px] font-black tracking-[3px]">Combat Intelligence</h3>
            </header>

            <div class="pt-4 border-t border-white/5">
                <h4 class="text-[9px] font-black text-gray-500 uppercase tracking-widest mb-2">Combat Protocol</h4>
                <p class="text-[9px] text-gray-600 italic leading-relaxed">
                    Deploying multiple tactical turns increases casualty projection but degrades operational efficiency. High-intensity strikes are recommended for well-fortified sectors.
                </p>
            </div>
        </div>

    </aside>
</div>

<style>
    .font-title { font-family: 'Orbitron', sans-serif; }
    .text-shadow-glow {
        text-shadow: 0 0 10px rgba(6, 182, 212, 0.5);
    }
</style>
