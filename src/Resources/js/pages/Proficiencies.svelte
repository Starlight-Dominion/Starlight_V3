<script>
    import { game } from '../stores/gameStore.svelte.js';
    import { fade, slide } from 'svelte/transition';

    let { level = 1, spent_points = 0, unspent_points = 1, allocated = {} } = $props();

    // Local allocation state
    let charisma = $state(allocated.charisma || 0);
    let attack = $state(allocated.attack || 0);
    let defense = $state(allocated.defense || 0);
    let spy_offense = $state(allocated.spy_offense || 0);
    let spy_defense = $state(allocated.spy_defense || 0);
    let wealth = $state(allocated.wealth || 0);

    let message = $state(null);
    let loading = $state(false);

    // Derived values
    const totalAllocated = $derived(charisma + attack + defense + spy_offense + spy_defense + wealth);
    const remainingPoints = $derived(level - totalAllocated);

    function adjust(stat, amount) {
        if (amount > 0 && remainingPoints <= 0) return; // No points available
        
        if (stat === 'charisma') {
            charisma = Math.max(0, charisma + amount);
        } else if (stat === 'attack') {
            attack = Math.max(0, attack + amount);
        } else if (stat === 'defense') {
            defense = Math.max(0, defense + amount);
        } else if (stat === 'spy_offense') {
            spy_offense = Math.max(0, spy_offense + amount);
        } else if (stat === 'spy_defense') {
            spy_defense = Math.max(0, spy_defense + amount);
        } else if (stat === 'wealth') {
            wealth = Math.max(0, wealth + amount);
        }
    }

    function resetPoints() {
        charisma = 0;
        attack = 0;
        defense = 0;
        spy_offense = 0;
        spy_defense = 0;
        wealth = 0;
    }

    async function commitAllocation() {
        if (loading) return;
        loading = true;
        message = null;

        const fd = new FormData();
        fd.append('charisma', charisma);
        fd.append('attack', attack);
        fd.append('defense', defense);
        fd.append('spy_offense', spy_offense);
        fd.append('spy_defense', spy_defense);
        fd.append('wealth', wealth);
        fd.append('_csrf', game.csrf);

        try {
            const res = await fetch('/proficiencies/allocate', {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            message = data;
            if (data.success) {
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }
        } catch (e) {
            message = { success: false, message: "Link interference detected. Retrying downlink..." };
        } finally {
            loading = false;
        }
    }

    const statsConfig = [
        {
            key: 'charisma',
            name: 'Charisma',
            desc: 'Reduces the credit cost of purchasing/upgrading armor, structures, and mine upgrades, and increases salvage refund rate of armory items by 1% per point.',
            cap: 'Capped at 30% max benefit.'
        },
        {
            key: 'attack',
            name: 'Attack Focus',
            desc: 'Enhances overall ground offensive combat rating by 1% per point.',
            cap: 'No cap.'
        },
        {
            key: 'defense',
            name: 'Defense Focus',
            desc: 'Enhances overall ground defensive combat rating by 1% per point.',
            cap: 'No cap.'
        },
        {
            key: 'spy_offense',
            name: 'Spy Offense',
            desc: 'Enhances espionage offensive power by 1% per point.',
            cap: 'No cap.'
        },
        {
            key: 'spy_defense',
            name: 'Spy Defense',
            desc: 'Enhances sentry counter-espionage defensive rating by 1% per point.',
            cap: 'No cap.'
        },
        {
            key: 'wealth',
            name: 'Wealth Generation',
            desc: 'Boosts hourly credit income from baseline and worker production by 1% per point.',
            cap: 'No cap.'
        }
    ];

    function getStatValue(key) {
        if (key === 'charisma') return charisma;
        if (key === 'attack') return attack;
        if (key === 'defense') return defense;
        if (key === 'spy_offense') return spy_offense;
        if (key === 'spy_defense') return spy_defense;
        if (key === 'wealth') return wealth;
        return 0;
    }
</script>

<div in:fade class="space-y-8 pb-24">
    <!-- HEADER -->
    <header class="border-b border-cyan-500/20 pb-6 flex flex-col md:flex-row justify-between items-start md:items-end gap-6">
        <div>
            <h1 class="text-4xl font-title font-black text-white uppercase tracking-tighter text-shadow-glow">Commander Proficiencies</h1>
            <p class="text-cyan-500/60 text-[9px] font-bold uppercase tracking-[4px] mt-2 italic">Allocate neural enhancement points to optimize sector efficiency.</p>
        </div>

        <div class="flex gap-4">
            <div class="bg-dark-translucent border border-cyan-500/20 p-4 rounded-xl flex flex-col justify-center min-w-[120px]">
                <span class="block text-[8px] font-black text-gray-600 uppercase tracking-widest text-center">Commander Level</span>
                <span class="text-xl font-black text-cyan-400 text-center">LVL {level}</span>
            </div>
            <div class="bg-dark-translucent border border-cyan-500/20 p-4 rounded-xl flex flex-col justify-center min-w-[120px] {remainingPoints > 0 ? 'ring-1 ring-cyan-500/40 shadow-[0_0_15px_rgba(6,182,212,0.15)]' : ''}">
                <span class="block text-[8px] font-black text-gray-600 uppercase tracking-widest text-center">Available Points</span>
                <span class="text-xl font-black text-center {remainingPoints > 0 ? 'text-cyan-400 font-bold' : 'text-gray-500'}">{remainingPoints}</span>
            </div>
        </div>
    </header>

    <!-- NOTIFICATION BAR -->
    {#if message}
        <div in:slide class="p-4 rounded-xl text-[10px] font-black uppercase text-center border {message.success ? 'bg-cyan-900/20 border-cyan-500 text-cyan-400' : 'bg-red-950/30 border-red-500 text-red-500'}">
            {message.message}
        </div>
    {/if}

    <!-- STATS LIST -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {#each statsConfig as stat}
            <div class="bg-dark-translucent border border-white/5 p-6 rounded-2xl flex flex-col justify-between hover:border-cyan-500/20 transition-all">
                <div class="space-y-2">
                    <div class="flex justify-between items-center">
                        <h3 class="text-sm font-title font-black text-white uppercase tracking-wider">{stat.name}</h3>
                        <span class="text-lg font-mono font-black text-cyan-400">{getStatValue(stat.key)} Pts</span>
                    </div>
                    <p class="text-xs text-gray-400 leading-relaxed">{stat.desc}</p>
                    <p class="text-[9px] font-bold text-cyan-600 uppercase tracking-wider">{stat.cap}</p>
                </div>

                <div class="mt-6 flex items-center justify-between gap-4 border-t border-white/5 pt-4">
                    <span class="text-[10px] font-bold text-gray-500 uppercase">Neural Integration</span>
                    <div class="flex items-center gap-2">
                        <button 
                            onclick={() => adjust(stat.key, -1)}
                            disabled={getStatValue(stat.key) <= 0 || loading}
                            class="w-10 h-10 bg-white/5 border border-white/10 rounded-xl font-black text-gray-400 hover:text-white hover:bg-white/10 transition-all disabled:opacity-30 disabled:pointer-events-none"
                        >
                            -
                        </button>
                        <button 
                            onclick={() => adjust(stat.key, 1)}
                            disabled={remainingPoints <= 0 || loading}
                            class="w-10 h-10 bg-cyan-950/40 border border-cyan-500/20 rounded-xl font-black text-cyan-400 hover:bg-cyan-500 hover:text-black transition-all disabled:opacity-30 disabled:pointer-events-none"
                        >
                            +
                        </button>
                    </div>
                </div>
            </div>
        {/each}
    </div>

    <!-- COMMAND CONTROLS -->
    <div class="border-t border-cyan-500/20 pt-8 flex flex-col sm:flex-row justify-end gap-4">
        <button 
            onclick={resetPoints}
            disabled={totalAllocated === 0 || loading}
            class="px-8 py-4 bg-red-950/20 border border-red-900/30 text-red-500 rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-red-900 hover:text-white transition-all disabled:opacity-40"
        >
            Reset allocation
        </button>
        <button 
            onclick={commitAllocation}
            disabled={loading}
            class="px-10 py-4 bg-cyan-500 text-black rounded-xl text-[10px] font-black uppercase tracking-widest hover:bg-cyan-600 transition-all disabled:opacity-50"
        >
            Commit changes
        </button>
    </div>
</div>
