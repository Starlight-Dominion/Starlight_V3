# Tactical Ratings Calculation Breakdown

This document provides a detailed breakdown of how offensive and defensive stats are calculated within **Starlight Dominion**. All tactical ratings are managed by the [TacticalService](file:///Users/mungus/projects/sdo/src/Services/TacticalService.php).

---

## 1. Core Formulas

The game calculates four tactical ratings: **Offense Power**, **Defense Rating**, **Espionage Rating**, and **Sentry Rating**. Each rating follows the same architectural structure:

$$\text{Final Rating} = \lfloor \text{Base Power} \times \text{Leader Attribute Bonus} \times \text{Structure Multiplier} \rfloor$$

---

## 2. Component Explanations

### A. Base Power (Units + Gear)
Base power is determined by the total number of units multiplied by their base combat power, plus any applicable gear bonuses. The gear bonus enforces a **1:1 Unit-to-Item** math rule, meaning a unit can only benefit from one equipped item.

$$\text{Base Power} = (\text{Unit Count} \times \text{Unit Base Stat}) + \text{Gear Bonus}$$

$$\text{Gear Bonus} = \sum_{\text{Equipped Items}} \left( \min(\text{Unit Count}, \text{Item Quantity}) \times \text{Item Stat Bonus} \right)$$

### B. Leader Attribute Bonus
Dominion attribute points add a flat percentage increase (1% per point) to the final output:

*   **Offense Power** is boosted by **Strength**: `1 + (strength_points * 0.01)`
*   **Defense Rating** is boosted by **Constitution**: `1 + (constitution_points * 0.01)`
*   **Espionage Rating** is boosted by **Dexterity**: `1 + (dexterity_points * 0.01)`
*   **Sentry Rating** is boosted by **Charisma**: `1 + (charisma_points * 0.01)`

### C. Structure Multiplier
All structures built in the dominion contribute to the global offense and defense multipliers by summing their respective levels' buff values:

*   **Offense Multiplier**: `1 + (Sum of buff_offense across all structures / 100.0)`
*   **Defense Multiplier**: `1 + (Sum of buff_defense across all structures / 100.0)`

---

## 3. Rating-Specific Details

### I. Offense Power (Attacking Strength)
Calculates the force projected during standard battlefield attacks:
*   **Unit**: `soldiers` (Base Offense: `10` or database value)
*   **Gear**: Items equipped under `soldiers` unit type using `attack_bonus`.
*   **Attribute**: Strength.
*   **Structure Buff**: `buff_offense` (e.g. from military installations).

### II. Defense Rating (Frontline Defense)
Determines resistance against standard battlefield attacks:
*   **Unit**: `guards` (Base Defense: `15` / `power_defense`)
*   **Gear**: Items equipped under `guards` unit type using `defense_bonus`.
*   **Attribute**: Constitution.
*   **Structure Buff**: `buff_defense`.

### III. Espionage Rating (Spying Attack)
Calculates power used when conducting spy operations:
*   **Unit**: `spies` (Base Offense: `10` / `power_spy_offense`)
*   **Gear**: Items equipped under `spies` unit type using `attack_bonus`.
*   **Attribute**: Dexterity.
*   **Structure Buff**: `buff_offense`.

### IV. Sentry Rating (Spying Defense / Counter-Intel)
Determines resistance against espionage agents:
*   **Unit**: `sentries` (Base Defense: `25` / `power_spy_defense`)
*   **Gear**: Items equipped under `sentries` unit type using `defense_bonus`.
*   **Attribute**: Charisma.
*   **Structure Buff**: `buff_defense`.

---

## 4. Verification of Unit & Structure Inclusion

### Are all units included?
*   **Yes, combat units are fully included**: The four combat unit types (`soldiers`, `guards`, `spies`, `sentries`) map directly to their corresponding tactical ratings.
*   **Utility Workers**: Non-combatants (`workers`) do not participate in military calculations. This is intentional to separate economic resource production from military power.

### Are all structures included?
*   **Yes**: The SQL logic dynamically joins all active records in the `dominion_structures` table against their current `structure_levels` definition to sum `buff_offense` and `buff_defense`. Any structure type (e.g., Planetary Foundation, Economy Hub, Armory) that has levels defining positive `buff_offense` or `buff_defense` values in the database is automatically factored in.
