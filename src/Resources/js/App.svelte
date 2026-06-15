<script>
    import { game } from './stores/gameStore.svelte.js';
    
    import ResourceHeader from './components/ResourceHeader.svelte';
    import PublicNav from './components/PublicNav.svelte';

    // Page Components
    import Landing from './pages/Landing.svelte';
    import Login from './pages/Login.svelte';
    import Register from './pages/Register.svelte';
    import About from './pages/About.svelte';
    import Terms from './pages/Terms.svelte';
    import Contact from './pages/Contact.svelte';
    import Dashboard from './pages/Dashboard.svelte';
    import Admin from './pages/Admin.svelte';
    import Structures from './pages/Structures.svelte';
    import Mines from './pages/Mines.svelte';
    import Battlefield from './pages/Battlefield.svelte';
    import Armory from './pages/Armory.svelte';
    import Bank from './pages/Bank.svelte';
    import Foundation from './pages/Foundation.svelte';
    import Upgrades from './pages/Upgrades.svelte';
    import Settings from './pages/Settings.svelte';
    import Spy from './pages/Spy.svelte';
    import Training from './pages/Training.svelte';
    import Recruit from './pages/Recruit.svelte';
    import BattleReport from './pages/BattleReport.svelte';
    import Rules from './pages/Rules.svelte';
    import Proficiencies from './pages/Proficiencies.svelte';
    import AllianceHub from './pages/alliance/AllianceHub.svelte';
    import AllianceBank from './pages/alliance/AllianceBank.svelte';
    import AllianceStructures from './pages/alliance/AllianceStructures.svelte';
    import AllianceForum from './pages/alliance/AllianceForum.svelte';
    import AllianceThread from './pages/alliance/AllianceThread.svelte';
    import AllianceManagement from './pages/alliance/AllianceManagement.svelte';
    import AllianceUnaligned from './pages/alliance/AllianceUnaligned.svelte';

    const components = {
        'home': Landing,
        'auth/login': Login,
        'auth/register': Register,
        'pages/about': About,
        'pages/rules': Rules,
        'pages/terms': Terms,
        'pages/contact': Contact,
        'dashboard/index': Dashboard,
        'admin/index': Admin,
        'alliance/hub': AllianceHub,
        'alliance/bank': AllianceBank,
        'alliance/structures': AllianceStructures,
        'alliance/forum': AllianceForum,
        'alliance/thread': AllianceThread,
        'alliance/management': AllianceManagement,
        'alliance/unaligned': AllianceUnaligned,
        'structures/index': Structures,
        'mines/index': Mines,
        'battlefield/index': Battlefield,
        'battlefield/report': BattleReport,
        'armory/index': Armory,
        'bank/index': Bank,
        'foundation/index': Foundation,
        'upgrades/index': Upgrades,
        'settings/index': Settings,
        'spy/index': Spy,
        'training/index': Training,
        'combat/recruit': Recruit,
        'proficiencies/index': Proficiencies
    };

    const ActiveComponent = $derived.by(() => {
        const comp = components[game.component];
        if (comp) return comp;
        if (game.user && game.component === 'home') return Dashboard;
        return Landing;
    });

    const isPublicView = $derived(['home', 'pages/about', 'pages/rules', 'pages/terms', 'pages/contact', 'auth/login', 'auth/register'].includes(game.component));
    const isAdminView = $derived(game.component.startsWith('admin/'));

    const bgUrl = "/images/backgroundMain.avif";
</script>

<div 
    class="min-h-screen flex flex-col bg-[#030712] text-gray-300 font-sans selection:bg-cyan-500/30 bg-cover bg-center bg-fixed relative"
    style="background-image: url('{bgUrl}');"
>
    <div class="absolute inset-0 bg-gradient-to-b from-[#030712]/60 via-[#030712]/50 to-[#030712]/90 z-0 pointer-events-none"></div>

    <div class="flex flex-col flex-grow z-10">
        {#if game.is_impersonating}
            <div class="bg-red-600 text-white py-2 px-6 text-center border-b border-black/20 relative z-[100] shadow-xl">
                <p class="text-[9px] font-black uppercase tracking-[3px] flex items-center justify-center gap-4">
                    <span class="animate-pulse text-xl">⚠️</span>
                    Neural Link Active: Impersonating Commander {game.user?.username}
                    <a href="/admin/stop-impersonating" class="bg-white text-red-600 px-4 py-1 rounded font-black hover:bg-gray-200 transition-colors ml-4">Terminate Link</a>
                </p>
            </div>
        {/if}

        {#if game.global_broadcast && game.global_broadcast.trim() !== ''}
            <div class="bg-red-900/90 text-white py-3 px-6 text-center border-b border-white/10 backdrop-blur-md relative z-50">
                <p class="text-[10px] font-black uppercase tracking-[5px] flex items-center justify-center gap-4">
                    <span class="w-2 h-2 bg-white rounded-full animate-pulse shadow-[0_0_10px_white]"></span>
                    {game.global_broadcast}
                    <span class="w-2 h-2 bg-white rounded-full animate-pulse shadow-[0_0_10px_white]"></span>
                </p>
            </div>
        {/if}

        {#if game.user && !isPublicView}
            <ResourceHeader />
            <main class="flex-grow w-full max-w-7xl mx-auto px-6 py-8">
                <div class="bg-[#080b16] border border-white/5 rounded-2xl p-6 md:p-8 shadow-2xl">
                    <ActiveComponent {...game.props} />
                </div>
            </main>
        {:else}
            <PublicNav />
            <main class="flex-grow">
                <ActiveComponent {...game.props} />
            </main>
        {/if}

        <footer class="bg-[#030712]/95 backdrop-blur-md border-t border-cyan-500/10 py-12 relative overflow-hidden">
            <div class="max-w-7xl mx-auto px-6 relative z-10 flex flex-col md:flex-row justify-between items-center gap-8">
                <div class="flex flex-col items-center md:items-start gap-2">
                    <div class="flex items-center gap-3">
                        <span class="w-2 h-2 bg-cyan-500 rounded-full animate-pulse shadow-[0_0_8px_rgba(6,182,212,1)]"></span>
                        <span class="text-white font-title font-black text-xs uppercase tracking-[4px]">
                            Starlight Dominion
                        </span>
                    </div>
                </div>

                <nav class="flex gap-10">
                    <a href="/rules" class="text-[10px] font-bold text-cyan-400 uppercase tracking-widest hover:text-white transition-colors">Protocols</a>
                    <a href="/terms" class="text-[10px] font-bold text-gray-500 uppercase tracking-widest hover:text-cyan-400 transition-colors">Sector Laws</a>
                    <a href="/about" class="text-[10px] font-bold text-gray-500 uppercase tracking-widest hover:text-cyan-400 transition-colors">Command Manual</a>
                    <a href="/contact" class="text-[10px] font-bold text-gray-500 uppercase tracking-widest hover:text-cyan-400 transition-colors">Signal Uplink</a>
                </nav>

                <div class="text-[9px] font-mono text-gray-700 uppercase tracking-tighter">
                    &copy; 2026 STARLIGHT DOMINION
                </div>
            </div>
        </footer>
    </div>
</div>
