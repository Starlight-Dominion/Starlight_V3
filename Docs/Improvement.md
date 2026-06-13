## 🛠️ Category 1: Gameplay Integrity & Exploits

  ### 1. Armory Multi-Equipping Exploit (1:1 Rule Violation)

  • Vulnerability: While the game math enforces a 1:1 Unit-to-Item combat rating limit per item type, there is no server-side validation in  ArmoryService::toggleEquip()  to prevent a player from equipping multiple different
  gear items in the same category (e.g. equipping both 100 Pulse Rifles and 100 Railguns under  main_weapon  simultaneously, which defines  slots = 1 ).
  • Consequence: Players can stack equipment bonuses across categories to multiply their offensive/defensive ratings beyond intended thresholds.
  • Remediation: Validate category slot capacity before equipping. If equipping an item exceeds the slot limit, automatically unequip the oldest items in that category or reject the transaction.

  ### 2. Missing Turn Costs in Unit Training

  • Bug: The  units  database table seeds  cost_turns  (e.g., Soldiers = 2, Spies = 5, Sentries = 3), and the Commander's Manual states that enlistment requires Tactical Turns. However, TrainingService.php does not validate or
  deduct turns.
  • Consequence: Players can mobilize unlimited armies instantly without consuming turns.
  • Remediation: Update  TrainingService::train()  to check and deduct  $unit->cost_turns * $quantity  from the dominion's turns balance.

  ### 3. Infinite Turn-Generation Loophole via Untraining

  • Exploit: Because training units costs 0 turns (due to the bug above), and UntrainingService.php rewards players with turns ( $rewardTurns ), players can train units and immediately untrain them to generate infinite turns
  (limited only by the 1-hour untraining cooldown).
  • Remediation: Remove turn rewards from untraining entirely, or clamp the returns so they never exceed a fraction of the turns spent during training.

  ### 4. Stasis Immunity Loophole

  • Loophole: The stasis system (SettingsService.php) sets a  stasis_until  timestamp. However, neither BattlefieldService.php nor SpyService.php checks this column.
  • Consequence: Players in stasis can still be attacked, and players in stasis can continue launching attacks without breaking stasis.
  • Remediation: Block attacks on players in stasis, and break/prohibit attacks from players who have stasis engaged.
  ──────
  ## ⚡ Category 2: Performance & Query Optimization

  ### 5. N+1 Queries in Tactical Ratings

  • Inefficiency: TacticalService.php executes four separate database queries via  getEquippedItemsByType()  to load equipped gear for each combat division.
  • Consequence: Unnecessary database round-trips on a critical, high-frequency gameplay path (called on every battlefield view, combat execution, and espionage attempt).
  • Remediation: Batch load all equipped items for the dominion in a single database query, then group/filter by unit type in-memory.

  ### 6. Double Querying during Recruitment Clicks

  • Inefficiency: In  RecruitmentService::processClick() , the database row is locked via  lockActiveSession() . Immediately after,  incrementClicks()  queries the database again using  RecruitmentSession::find($id)  to
  increment the count, bypassing the locked entity.
  • Remediation: Pass the locked session object directly to avoid the redundant database lookup.
  ──────
  ## 🔒 Category 3: Concurrency & System Reliability

  ### 7. Concurrent Session Bypass in Recruitment

  • Race Condition:  RecruitmentService::startSession()  checks the daily limits and initializes a session without a database transaction or lock.
  • Consequence: If a player triggers concurrent requests, they can bypass the daily/3-day caps and initialize duplicate active recruitment sessions.
  • Remediation: Wrap status checks and session initialization in a database transaction with a write lock.

  ### 8. Distributed Tick Logger Race Condition

  • Loophole: The tick-dispatcher.php script uses a hardcoded  sleep(10)  wait state before running  finalizeTickLog() .
  • Consequence: In large databases where processing takes longer than 10 seconds, the dispatcher deletes the Redis metrics hash prematurely, causing incomplete tick logs.
  • Remediation: Track the number of dispatched chunks in Redis and only invoke the finalization routine once the pending chunk count reaches zero.

  ### 9. Combat Win/Loss Metric Discrepancy

  • Bug: EloquentCombatRepository.php and  countLosses()  count wins/losses using  attacker_damage > defender_damage . However, combat outcomes are determined by underdog victory math ( $ratio >= $underdogMinRatio ).
  • Consequence: A player can win a battle via underdog math (saving the record as  victory ), but have it recorded as a loss in their win/loss statistics.
  • Remediation: Query the  outcome  enum column directly.

  ### 10. Stale Bank Cooldown UI Telemetry

  • Telemetry Gap: The bank page does not trigger  rechargeSlots()  when loaded, meaning the client displays a stale  deposits_today  cooldown count until they make another deposit attempt.
  • Remediation: Trigger slot recharge checks during bank page initialization.
  ──────
   Phase 1: Strategic Implementation Plan

  Here is a step-by-step plan to address these architectural concerns.

    graph TD
        A[Fix Armory Equipping & Slot Enforcements] --> B[Fix Unit Training Turn Deductions & Untraining Loop]
        B --> C[Implement Stasis Validation in Battlefield/Spy Actions]
        C --> D[Optimize Database Queries: Tactical N+1 & Recruitment Double Queries]
        D --> E[Resolve Concurrency, Cooldown, and Stats Telemetry Issues]

  ### Involves the following files:

  • PHP Services:  ArmoryService ,  TrainingService ,  UntrainingService ,  BattlefieldService ,  SpyService ,  BankService ,  TickService
  • Repositories:  EloquentDominionArmoryRepository ,  EloquentCombatRepository ,  EloquentRecruitmentRepository
  • Controllers:  BankController ,  BattlefieldController ,  SpyController
  ──────
  ### Architectural Walkthrough (The "Why")

  • Reactivity & State Management: Updating the backend state (stasis, turns, equipped loadouts) will immediately flow into the Svelte 5 runes during the telemetry synchronization ( window.navigate  and telemetry
  synchronization).
  • Security & Scalability: Wrapping recruitment starts in transactions prevents concurrency abuse. Switching the tick dispatcher from  sleep(10)  to Redis counters ensures correct metrics regardless of database size.
  • Database Integrity: Restoring win/loss calculation to the  outcome  column ensures deterministic statistics that match player experience.