# Changelog

All notable changes to Mining Manager will be documented in this file.

## [3.0.1] - 2026-12-03 - The Ecosystem Era: Eclipse, Fixes and Improvements

**Backwards compatible.** Four migrations: 000043 adds three columns to `mining_taxes` for who let a bill off, when and why, 000044 adds one for how much of a bill was waived when only part of it was, 000045 adds one to `webhook_configurations` so a webhook can take the Plugin Health Report, off on every webhook, and 000046 adds three to `mining_ledger_daily_summaries` for the mining a day's tax figures leave out, empty on every day before the update. Nothing already stored changes. Manager Core is still optional. Where it is installed, 1.2.0 is the oldest release this one is tested with: on an older one, `mining.tax_reopened` isn't sent and prices are copied on the scheduled refresh rather than when Manager Core says they are in, and everything else works as before.

### Moon Extractions

- Fixed: **a cancelled pull showed as still on its way.** When a pull was cancelled in game and a new one started on the same refinery, All Extractions listed both, the cancelled one as Extracting with its old arrival date, and Moon Analytics counted it in its month. Its own page counted down to an arrival that was never coming, and Manager Core was told it was ready, unstable and expired at the times it would have had. A cancelled pull is left off All Extractions and Moon Analytics now, past months included, shows as Cancelled wherever it is listed, has no countdown, and sends no events. It stays in its moon's history, marked Cancelled. Nothing stored changes.
- **A pull replaced by a newer one is marked cancelled, notice or not.** Only the game's cancel notification marked a pull cancelled, so with no character able to read the corporation's notifications the old pull stayed Extracting. A refinery runs one pull at a time, so once a newer pull has been under way on the same refinery for an hour, the older one is marked cancelled and Extraction Cancelled goes out. This covers pulls still on their way; nothing that has arrived or been archived is touched.
- Fixed: **the planner kept pointing at a pull nobody could start any more.** A planned pull has to be started in game at least 6 days before it is due. Once that moment passed with nothing started, Moon Not Rescheduled, Next Extraction Planned, Resend Next-Pull Notices and the `Not planned` badge still took it as the refinery's next pull, and the planner showed it as if it were coming. They skip it now and name the next pull that can still happen.
- **Missed pulls.** Four hours after a planned pull's last possible start, the time an extraction set just before then can take to reach SeAT, a pull with nothing seen in game is marked missed. It stays on the planner calendar, red and struck through, and can't be moved. While its arrival is still ahead, a note at the top of the planner lists it with the refinery's next planned pull and when to start that one by, or the drill already running in game on another timer. Next Extraction Planned says so once, to the same webhooks, as Planned Pull Missed: the pull missed, when it had to be started by, and the next planned pull (or that it is already running), a drill running on another timer, or the earliest a chunk could arrive if nothing else is planned. The planner history records it. A pull that turns up in game after all is matched as usual, and one set late for about the same time goes to the Scheduling mismatches banner. A missed final pull no longer ends the refinery's plan, so its reminders start again. Pulls already past their arrival when you update are left as they were.
- **The simulator's mined-share slider starts at the whole chunk.** It started at the average share mined of the moon's last six archived chunks, so a moon nobody had mined well came out worse than it is. That average, or the corporation's last twenty when the moon has none, is shown under the slider now, to move it to.
- **Export our moons.** The Moon Compositions tab exports every moon the Moon Owner Corporation holds to Excel, PDF or CSV: region, system, planet, moon, full moon name, the structure on it, its composition, and the refined value of one 30 day and one 56 day extraction. Each refinery is valued without a yield rig and with one, and the file says whether a rig is fitted; where none is seen, the with-rig value assumes a Tech I rig, so you can see what fitting one would add. Metenox drills can be included, with their bay value, fuel over the same days and profit after fuel; the fuel needs Manager Core and Structure Manager 2.0.5 or newer, and without them those columns stay empty. A moon nobody has scanned is listed with its composition and values empty. Directors, admins and moon managers, and Allow Data Export switches it off like every other export.

### Mining Ledger

- Fixed: **Best Day on My Mining was one character's best day.** It took the best day of any single character, while Daily Average is worked out on the whole account, so with several characters Best Day could come out below the average. It adds up each day across the characters in view now and takes the best. With one character picked it comes out the same as before. Reported by Kei Katsushika.
- Fixed: **Top Miners, the dashboards and My Mining left out mining at other corporations' refineries.** A day's summary is the tax worksheet, and mining no tax rule covers is left out of it: moon ore from a refinery another corporation owns, unless the tax profile taxes all moon ore, and before tax profiles any character's mining outside the configured corporations. The pages that show what was mined read the same figures, so that mining went missing from them while the Mining Ledger and Analytics counted it, and a player's month on Top Miners could come out lower than on the Mining Ledger. From the update on, a day's summary keeps that mining beside its tax figures, and Top Miners and your rank on it, the mined value and quantity cards and charts on the member and director dashboards and the corporation tab, My Mining's totals, Best Day, Daily Average, Corp Rank and charts, and the monthly statistics count it. Tax figures, bills, the exemption threshold and the minimum tax never read it, so no bill changes. Days before the update are left as they were. Reported by Axel Odinson.
- **My Performance.** A new tab on the Mining Ledger, next to My Mining, with Analytics' performance charts for your own characters: mining trends, ore by ISK and by quantity, each character's activity, systems, and the week by day, split by character. Filter by dates, source and ore type, by one of the corporations your characters are in, and by all your characters or one of them. Members can open it, and it never shows anyone else's characters.

### Pricing

- Fixed: **with Manager Core as the price provider, Buy Orders priced items at the lowest buy order on the market.** Manager Core describes each side of the order book, and both sides were read at their lowest figure, so an item could be priced off a bid of 0.01 ISK, and Average came out halfway between that bid and the lowest sell order. At Jita on 7 November that made Tritanium 0.01 ISK on Buy Orders, where the highest buy order was 4.05, and 2.05 on Average, where it should have been 4.07. Buy Orders now reads the highest buy order, and Average halfway between that and the lowest sell order. The same goes for the Jita fallback through Manager Core and for `mining-manager:cache-prices`.
- Fixed: **the Jita fallback through Manager Core priced Average at the lowest sell order.** It now asks Manager Core for both sides in one call and takes the halfway point.
- Fixed: **an item with orders on one side only was priced on Average at half of that side**, by Fuzzwork and by `mining-manager:cache-prices`. It is now priced at the side that has orders.
- Fixed: **Janice never priced Amarr.** With Janice's market set to Amarr, Mining Manager asked Janice for market 1, which in Janice's own list of markets is The Forge, Jita's whole region, and Janice never answered it: every request timed out after 30 seconds or came back HTTP 400, so Amarr prices came from the fallback price provider or stayed as cached. It asks for Janice's Amarr market (115) now, and so does the fallback price provider when it's Janice and the market is Amarr.
- Fixed: **Fuzzwork priced each trade hub from its whole region.** Jita was every order in The Forge, Amarr every order in Domain and so on, so Sell Orders was the cheapest sell order anywhere in the region, which can sit systems away and well under what the hub sells at, and Buy Orders the highest buy order in the region. On my test install on 8 November, Tritanium at Jita came back 3.50 sell and 3.92 buy, where Jita 4-4 had 4.16 and 3.92. Fuzzwork is now asked about the hub's station: Jita 4-4, Amarr VIII, Dodixie IX Moon 20, Hek VIII Moon 12 or Rens VI Moon 8. A home region that isn't a hub's is still priced across the region. This covers Fuzzwork as the price provider and as the fallback price provider, which it is by default.
- Sell Orders through Manager Core and Janice at Jita were right before and have not changed. Prices are read this way from the update on, and the update does not go back over anything already priced.
- Fixed: **with Manager Core as the price provider, the price type set in Manager Core was ignored.** The pricing tab hides Mining Manager's own Price Type when Manager Core is the provider and sends you to Manager Core's Pricing Preferences to set Buy, Sell or Average, but values were worked out with the hidden setting all along. Manager Core's choice is used now, and a change there applies straight away. Mining Manager's own setting is still what it hands Manager Core as its default, and what it uses with any other provider. Values are worked out this way from the update on; nothing already valued changes.
- Fixed: **`mining-manager:cache-prices` crashed in its own error handling.** When the call to Manager Core failed, or Manager Core answered in a shape the command didn't expect, it went to write a warning to the log and stopped with `Class "MiningManager\Console\Commands\Log" not found` instead. It writes the warning now, and a failed call ends the sync the way it was meant to.

### Payments

- **Waive a bill.** Mark as Paid was the only way to close a bill the corporation had decided not to collect, and it recorded ISK that never reached the wallet, so Collected ran ahead of what came in. Waive, on a bill's page and for several bills at once on Tax Overview, lets the whole bill off and records nothing as received. It asks for a reason, and the bill keeps who waived it, when and why. Whatever was paid on it, from the wallet, the member's balance or by hand, moves to the member's balance on Account Balances, and the next wallet check pays their oldest open bill with it, so a payment made before the waive ends up where one made after it does. The bill's page, Tax Overview and My Taxes show what was waived beside what was paid, Collected on Tax Overview shows what was waived this month, Tax Overview's status filter has Waived and Exempted, and the tax chart on the director dashboard has a Waived bar. A waived bill is let off the way an exempted one is: no reminders, never overdue, `mining.tax_written_off` to Manager Core, and left out of Corp Wallet Manager's tax compliance. Setting it back to Unpaid with Change Status undoes it; until then it can't be marked paid or sent a reminder. Admins only. Setting a bill to Exempted records who and when too; bills let off before the update have no such record.
- **Waive part of a bill.** Waive lets off 25%, 50% or 75% of a bill as well as all of it, on a bill's page and for several bills at once on Tax Overview. The share is of the whole bill, so 50% of a 100M bill with 30M paid lets 50M off and leaves 20M to pay. When more was paid than is now due, the bill is paid and the rest moves to the member's balance, as for a bill waived whole. While the bill is open the share can be raised, lowered or taken off with None, and 100% lets off whatever is left. The bill's page, Tax Overview and My Taxes show the share waived and what is left to pay, and the tax banner on the dashboards, My Mining and a theft incident's bill say how much was waived beside what was billed and paid. Total Owed and Overdue on Tax Overview say what their bills were for and how much of that was waived and paid. Waived tax, on bills waived whole as well, shows under Total Tax on Mining Summary, as a Tax Waived bar on the income chart on the member and personal dashboards, as an Amount Waived line on My Taxes' Tax Trend, and in a banner on My Taxes beside the event discount, with what is left to pay on each bill still collected. The invoice, reminders and the overdue notice ask for what is left and say how much was waived, on Discord, Slack and EVE mail, and a payment code's instructions ask for what is left. Collected's waived this month, the dashboard's Waived bar, reports, the tax exports, Tax Trace, Tax Pipeline's overdue list, the monthly statistics, `/metrics` and a character's summary on the REST API count the waived part as let off rather than owed or paid; `/taxes` has it as `waived_amount`, and the character summary has `total_waived`. A bill waived in part keeps what it was for, like one with money on it. It is still collected, so it gets reminders and can turn overdue on the rest, Manager Core hears `mining.tax_paid` when it is settled, and `mining.tax_written_off` is kept for bills let off whole. Admins only, like Waive.
- **A bill waived or exempted keeps what it was for.** Recalculating its period no longer works it out again, and the mining behind it is no longer re-priced, the same as for a bill with money on it. What was let off is the bill less anything still paid on it, so it would have moved with it.
- **Exempting a bill gives back what was paid on it.** Exempted left whatever was paid on the bill, and only the rest counted as let off. A bill that should never have been raised keeps none of the member's money now: what was paid moves to the member's balance, as for a waived bill. This applies to bills exempted from the update on; a bill exempted before keeps what is on it.
- **Mark as Paid says what it is for.** Both Mark as Paid windows say it is only for ISK that reached the moon owner's wallet by a route the wallet check can't see, such as a payment sent to the wrong character and passed on. Used to let a bill off, it records ISK that never arrived, the corporation wallet comes up short and other plugins can flag the gap as possible fraud. The windows link to Waiving a bill in Help, which now walks through waiving one bill and several.
- Fixed: **Tax Overview showed an exempted bill's due date in red** once it had passed, as if it were late. A bill let off has nothing owed on it, so its due date shows as for a paid one.
- Fixed: **Mark as Paid and reminders still treated an exempted bill as owed.** Marking one paid counted the whole bill as collected, a part payment left the rest owed again, and a reminder asked the member for it. A bill exempted or waived now turns both away, one at a time and in bulk, and its page and Tax Overview no longer offer them. If the money came in after all, set the bill back to Unpaid with Change Status first.
- Fixed: **Assign to invoice said "Could not assign this payment" although the payment had been applied.** After putting the payment on the bill, the wallet page also wrote a payment code row called `MANUAL` to mark it as assigned by hand. Payment codes are unique, so only the first assignment an install ever made could write it, and every one after that ended in an error with the bill already credited and the payment already taken off the pending list. Trying again then said it was already assigned. The marker is no longer written: the payment's own record already says who assigned it, when and with what note, and that is what the bill's payment history shows. A `MANUAL` row an install already has stays as it is, and is no longer turned back into a live code when its payment is undone.
- Fixed: **a payment quoting the code of an exempted bill opened the bill again.** Setting a bill to Exempted leaves its payment code live, and a payment quoting that code was put on the bill whatever its status: a short payment left it Partial and owed again, and a full one was taken by a bill nobody owed. The payment now goes to the member's other open bills, oldest first, and what is left is held as credit, the same as a payment that names no bill. With nothing else owed and credit switched off it stays on the pending list. This applies to payments matched from the update on; nothing already recorded changes.
- Fixed: **Change Status to Unpaid or Overdue left the money on the bill.** Only the status changed, so a bill marked paid by mistake and set back to Unpaid still showed everything as paid: nothing was left to pay on it, it went overdue and was reminded, and no payment could close it. Change Status is the way to undo Mark as Paid, so it now takes off what was recorded by hand (Mark as Paid, Change Status to paid, the bulk mark and payments recorded by hand) and makes the payment code live again. Wallet payments and held credit are the member's money, so they move to the member's balance on Account Balances, and the next wallet check pays their oldest open bill with it, which can be the same bill. With payments not matched automatically, their next bill draws it down instead. Undoing that wallet payment later still finds every part of it. Only money credited before payments were recorded one by one (before 2.0.4) has nothing to move: it stays on the bill, and a bill with only that on it keeps its status and says why. The page says what was taken off and what moved. Bills changed before the update are left as they are.
- Fixed: **Verify and `mining-manager:verify-payments` called a payment held as credit a failure.** A payment that went wholly to account balance, because nothing was open to put it against, was reported as "could not be matched" or "Matched but not applied" although the money had landed. Both now say it was held.
- **Undo a payment assigned by hand.** A payment assigned by hand, to a bill or as credit, has an Undo assignment button in Wallet Transactions on Wallet Verification, for directors and admins. Wallet Transactions has a Pending and an All switch now: Pending, which the page opens on, is the queue of payments still to apply, and All lists every payment in the period, where an assigned one can be undone. Undo takes the payment off and puts it back on the pending list. Credit the member has already spent can't be undone, and neither can a payment from before 2.0.4, which kept no record of where it went. When the bill opens again, its payment code is live again, whichever payment had closed it.
- Fixed: **a lock timeout or deadlock while claiming a wallet payment was logged as "already claimed".** Only a payment another run really has is logged that way now; anything else is logged as the error it is, and the payment is tried again on the next pass, as it was before.
- Fixed: **a payment assigned or a bill changed by SeAT's built-in admin account was recorded as done by 0.** That account has no main character, and the user id meant to stand in for it was never used. It is now.

### Manager Core

- Fixed: **a market changed on Manager Core's Pricing Preferences page took up to two refreshes to reach Mining Manager, with fallback prices in between.** The change was meant to clear Mining Manager's price cache at once, but it cleared a cache nothing is kept in, and Manager Core was only asked for the new market the next time a page loaded, with no refresh. Until Manager Core's own schedule fetched it, `mining-manager:cache-prices` found nothing to copy and went to the fallback price provider. Mining Manager now subscribes its types on the new market as the change is saved, asks Manager Core to fetch them straight away and drops them from the old market, so the next refresh copies the right prices.
- **Prices follow Manager Core's refresh.** Mining Manager listens for `pricing.market_refreshed` and copies its market's prices as soon as Manager Core says they are in, where it used to wait for its own next run up to 4 hours later. This needs a Manager Core that publishes the topic; without one nothing changes and the scheduled refresh does the copy as before. `mining-manager:cache-prices --manager-core-only` is that copy on its own: it never goes to a price provider.
- Fixed: **a queue worker kept pricing at the market it started with.** The market read from Manager Core was remembered for as long as the process lived, which for a worker is hours. It is asked for again after a minute now.
- **`mining.tax_reopened`.** A bill that was paid or let off and is open again, because a director set it back to Unpaid or Overdue, a payment on it was undone or what it owes went up, is announced with the status it had. Nothing was said before, so a plugin following the bill kept it as settled. This needs a Manager Core that knows the topic; until then nothing is sent.
- Fixed: **a part-paid bill passing its due date was never announced.** A part-paid bill stays Partial past its due date, and only a bill nothing was paid on turned Overdue and sent `mining.tax_overdue`. A part-paid one now sends it too, once, as it passes the same point, with `part_paid` set. This covers due dates passed from the update on.
- **Three new questions other plugins can ask through Manager Core**, for HR Manager and Structure Manager to build on. `mining.getCharacterMoonMining` takes a player's characters and a number of days and answers how many of the corporation's moons and refineries they mined at, how many chunks they mined, on how many days, and for how much. `mining.getRefineryMiners` takes refineries and days and answers, per refinery, how many characters and players mined there, a main and their alts counted once. `mining.getRefineryChunkState` takes refineries and answers where each one's chunk is: none, drilling, ready or unstable, with its arrival, fracture and end times and the share of it mined so far, worked out the way the archive records a chunk's completion. They read Mining Manager's own tables when asked and store nothing. No plugin asks them yet.
- **`mining.invoice_sent` says whether anyone got the invoice.** It goes out for every invoice raised, as before, whether a webhook took it or not, and now carries `sent_at`: when a webhook took it, or empty when none did. The invoice keeps the same time. The topic and its other fields are unchanged.
- `mining.tax_paid`, `mining.tax_overdue` and `mining.tax_written_off` carry a key per change rather than per bill now, so a bill paid again after reopening isn't dropped as a repeat. The topics and their fields are unchanged.
- Fixed: **`mining.tax_created` went out before the bill was saved.** It was published from inside the bill's database transaction, so a plugin listening for it, HR Manager for one, did its work inside the tax run's transaction and could hear of a bill that was then rolled back. It goes out once the bill is committed now, like every other event. The topic, its fields and its key are unchanged, and a bill that held credit pays off as it is raised is still announced before its `mining.tax_paid`.
- Fixed: **the mining and tax queries were only offered with Structure Manager installed.** `mining.getCharacterTaxStatus` and `mining.getCharacterRecentMining` read only Mining Manager's own tables, but were registered with Manager Core alongside the Structure Manager alerts. They are registered whenever Manager Core is installed now.
- **Mining Manager announces itself to Manager Core.** With Manager Core 1.2.1 or newer, its Diagnostics shows which version is installed and when it last checked in, and its Watchdog warns if Mining Manager stops loading or a link to it breaks. With an older Manager Core nothing is sent.

### Notifications

- **Plugin Health Report.** A new alert in the Plugin Health group, off on every webhook until you tick it. Once a day `mining-manager:plugin-health` looks for alerts switched on but bound to no webhook that would get them, alerts bound here that come from Manager Core and Structure Manager while one of them is not installed, and webhooks whose last delivery failed with nothing through since. The list goes to every webhook that takes it, whatever its corporation, when it changes and weekly while anything is left, with one all-clear once it empties. An install with nothing to report sends nothing, and webhook URLs are taken out of any error it quotes. Diagnostics shows the same list under System Validation, ticked or not, and `mining-manager:plugin-health --show` prints it.
- Fixed: **a moon or planner alert counted as sent whatever Discord answered.** Moon Ready, Moon Chunk Unstable, Extraction Started, Next Extraction Planned, Schedule Mismatch, Moon Not Rescheduled, Moons Need Planning and the planner's start reminders each got one attempt, so a Discord outage at that minute lost the alert. One every channel refuses is now tried again after 5, 15 and 30 minutes and then hourly, for as long as it still applies: Moon Ready until the chunk expires, Moon Chunk Unstable until it goes unstable, Extraction Started until the chunk arrives.
- Fixed: **an alert whose webhook was switched off counted as sent.** It waits now until a webhook bound to it is switched on again, within the same limits. An alert type switched off on Notification Settings, or one no webhook is bound to, still counts as said, as before.
- Fixed: **Next Extraction Planned could go out ahead of the Moon Ready it follows, or not at all.** It was sent in the same pass whether or not Moon Ready had gone, and never for an arrival the two-hourly extraction import announced first. It goes once Moon Ready has, whichever announced it, for arrivals from the update on.
- Fixed: **an Extraction Started alert from Manager Core's fast-poll was lost when it reached no channel.** Manager Core hands the in-game notification over once and counts it as delivered, and the plugin's own check stood aside while fast-poll was on, so a Discord outage at that moment meant no alert at all. The check now runs behind fast-poll. Fast-poll leaves a record of each start it announces, the check marks those, and it sends any start with no record from 15 minutes after the start, the time fast-poll gets to see it first. This covers starts from the update on.
- Fixed: **switching Extraction Started from Fast (Manager Core) to SeAT-native could announce recent starts a second time.** The check didn't know what fast-poll had announced, so a start from the last three days that it found unsent went out again. It looks for fast-poll's record in either mode now, for starts announced from the update on.
- Fixed: **Discord role names went into the role picker as HTML.** The picker next to each Discord Role ID on Settings > Notifications built its list straight from the names Discord gave, so a role whose name held markup ran it in the browser of whoever opened the picker. Anyone with Manage Roles on the linked Discord server could do that. Names show as plain text now.
- Fixed: **narrowing the role picker to one source hid the roles both sources have.** A role on both the SeAT Broadcast and the SeAT Connector list counted under only one of them, so choosing the other left it out and its count came out low. A role now shows and counts under every source it's in.

### Reports

- Fixed: **reports counted an exempted bill as unpaid.** A report's tax summary took everything left on every bill as outstanding, so an exempted bill, and now a waived one, showed as unpaid on the report, its PDF and its Discord post, and pulled the collection rate down. Waived is a line of its own now, left out of what is outstanding and of the rate, and the tax records export shows a let-off bill with nothing left to pay and what was waived beside it. Reports generated before the update keep their figures.
- Fixed: **reports counted characters where Analytics counts players.** A member mining on three characters counted three times in a report's miner count and could hold three places in its top miners, while Analytics counted them once under their main. Reports, the Miner Statistics export and the mining summary on Diagnostics count players now, with each player's top-list row under their main. Reports already generated keep the figures they were made with.

### Pages

- Fixed: **eight dialogs could open behind the page's dimmed backdrop.** Investigate and Resolve on Theft Detection (the list and an incident's page), New Schedule on Scheduled Reports, Send to Discord on a report, Generate Code on Payment Codes and the webhook dialog on Settings stayed inside the page, where AdminLTE's layout can leave them under the backdrop and out of reach. They open on top of the page now.
- Fixed: **Help's search only looked in the section that was open.** A match in any other section stayed hidden. It searches every section now, and choosing a section from the menu clears the search.
- Fixed: **Tax Overview's selection bar read "2 :count items selected".** Its text had a slot for the number that was never filled in, next to the count already shown. It reads "2 items selected" now.
- Fixed: **on a phone, info boxes showed their icon and no text.** Below 768 pixels wide, the rule meant to put each box's icon above its label and number lost to the desktop layout, so the icon took the whole width and the text had none. The Dashboard, My Mining, the ledger, tax, event, moon and theft pages, Help and the Extraction Simulator all had boxes that looked empty. The icon sits above the text now.
- Fixed: **the Extraction Simulator's four quick stats were squeezed.** They sat four to a row in the results column, which on a laptop is too narrow for that, so the most valuable ore broke two letters to a line. They sit two to a row now.
- **Plugins & Ecosystem in Help.** A new Help page lists the plugins Mining Manager works with, Manager Core as crucial and Structure Manager, SeAT Broadcast and SeAT Connector as optional, and says whether this server has each one. Under Key Features, each feature that needs another plugin has a box of its own: red while a crucial plugin is missing, yellow while only an optional one is.

### REST API

- Fixed: **the status filters didn't know every status.** `/taxes` turned away `partial` and `exempted`, and its `exempt` matched nothing, since the status is stored as `exempted`; `exempt` still works and means `exempted`. `/events` turned away `awaiting_approval`, `declined` and `held`, and `/extractions` turned away `fractured` and `cancelled`.
- `/metrics` has `partial`, what is left to pay on part-paid bills, and a character's summary has `outstanding`, everything still owed. Neither was in any figure before. Nothing already returned changes.

### Diagnostics

- Fixed: **Tax Pipeline's collection rate counted exempted bills as unpaid.** Step 2 now lists waived and exempted bills and what was let off, and leaves them out of the rate.
- **Tax Trace shows a bill let off.** A waived or exempted bill shows what was let off, when, by whom and why, on the page and in the CSV.
- Fixed: **the Valuation Test could call an ore unknown and untaxed that the ledger taxes.** It went by the plugin's list of ores, so an ore missing from the list, and abyssal and Triglavian ore, came out as unknown with no tax rate. It sorts ore the way the ledger and the tax run do now, with each one's own rate.
- Fixed: **Notification Testing couldn't preview the theft notifications on a custom URL.** Theft Detected, Critical Theft, Active Theft and Incident Resolved failed to build their embed with "Undefined variable $webhook" when you pasted a webhook URL instead of picking a saved webhook, so nothing usable went to the channel. They build and send now.
- Fixed: **Tax Trace and Tax Pipeline could check the month after the one you picked.** The month was read with today's day in it, so on the 31st picking a 30 day month such as September checked October, and from the 29th picking February checked March. Tax Pipeline's starting month had the same fault at the end of a month and could open on the current month instead of the last one. Both read from the 1st of the month picked now.
- **Tax Trace follows one bill.** Pick a bill from the character's bills, or give its ID or payment code, and the trace covers exactly the days that bill was billed for, with that bill alone. It used to take only a character ID and a calendar month, so on twice-a-month billing a November trace mixed the first half's bill with the second half's days. A character can be found by name as well as by ID, a trace can be one of the tax periods the account is billed on (its bills' periods, and its tax profile's for the days no bill covers yet), and each character's share of the tax is shown beside the bill. Download CSV saves the whole trace: what was traced, the bills, each character's share, every day as stored and as built again, every ore and the issues found. The bills listed include ones billed to another of the account's characters and deleted ones, marked as deleted. Admins only, like the rest of Diagnostics.

### Commands

- Fixed: **`mining-manager:diagnose-affiliation` told you to run `composer update`** to update SeAT. A bare `composer update` is the wrong way to update a Docker install, and on Composer 2.11 it fails outright. It now says to use SeAT's own upgrade steps.

### Tests

- Tests for reading prices from Manager Core and Fuzzwork, on Jita's order book as it stood on 7 November, and for the market Janice and Fuzzwork are asked about at each hub.
- Tests for what Help's Plugins & Ecosystem shows for each set of installed plugins.

## [3.0.0] - 2026-11-07 - The Ecosystem Era: Eclipse

**Forward-only.** On update, migration 000038 keeps a copy of every settings row in a new table, `mining_manager_settings_archive`, and moves your settings into tax profiles; 000039 then clears the rows nothing reads any more. Nobody has to set the plugin up again. Going back to 2.x means rolling both migrations back, which puts every row back from that copy.

Settings move into **tax profiles**. A tax profile decides how often bills go out, the prefix on their payment codes, and what is taxed at which rate. Each configured corporation has one of its own, and the **Global** profile taxes everyone else. Everything else is set once for the whole install.

This release also brings tax periods to the ledger, My Mining and the dashboards, the tax on every row of a character's ledger, invoices that list only what they taxed, theft detection that follows players rather than scans, and events narrowed to the refineries, ore and people you pick, with sign-ups.

### Tax Profiles

- **One profile for each configured corporation, and Global for everyone else.** A day's mining is taxed by the profile of the corporation the pilot was in that day. An account's bills follow the profile of its main character's corporation on the first of the month: its billing period and the prefix on its payment codes. Monthly and twice-a-month profiles run side by side, and Calculate Taxes works out every period in use. So does `calculate-taxes --period-start` when no period type is given; its `--corporation_id` option changes nothing under tax profiles.
- **A configured corporation never falls back to Global.** Adding one copies the Moon Owner's profile, and from then on its rates are its own. Taking one off the list makes its members non-members from the next day, while their bills for that month still follow its profile, on its billing period and code prefix, and the days they mined as members keep its rates. A corporation that had moon rates of its own before the update pays them at the Moon Owner's refineries from the day after it, where until now the Moon Owner's rates applied to everyone mining there. The move's report lists every change like this.
- **Global replaces the guest rates.** It taxes non-members for their mining at your refineries only, never their own mining elsewhere. With no corporation configured it taxes everyone, for all of their mining, as before.
- **Global moon rates of 100% keep non-members out.** Their mining at your refineries is billed at full price and flagged as theft as soon as it is imported, rather than once a bill is overdue, and paying the bill closes the incident. At 0% non-members mine for free, and the page says so: theft detection cannot flag anyone who never owes anything.
- **All moon ore means all of it.** A profile set to tax all moon ore now also taxes the moon ore its members mine away from your refineries, at other corporations' refineries SeAT tracks and in their own mining ledgers, from the day after the update. Only at your refineries works as before.
- Days before the update stay taxed under the old rules, whatever works them out again, and a day already billed keeps what it was billed.

### Settings

- **New pages: Setup, Tax profiles, Billing, Payments and Maintenance.** Setup holds the Moon Owner Corporation and the list of configured corporations. Tax profiles shows every profile side by side: billing period, code prefix, what is taxed and at what rate. Billing has small amounts, due dates and reminders, and payment codes. Payments has wallet matching, paying more than a bill, upfront payments and refunds.
- **General and Tax Rates are gone, and so is the corporation switcher.** A value saved while the switcher pointed at a corporation could be one nothing read. Every field now shows the value in use.
- **Maintenance shows what the move did**: every value written and why, the copies the plugin stopped reading, and what changed in effect. `mining-manager:settings-transfer` prints the same.
- **Features says what each switch does.** Several did less than their names suggested: Ledger Retention Period only ever trimmed archived moon extractions, and Enable Tax Tracking only hid the Calculate Taxes tab and the tax banner. Each is now named for what it does, with a line underneath saying so.
- **Settings that did nothing are gone**: items per page, currency decimals, compact mode, character portraits, Allow Public Statistics, Tax Record Retention, the event bonus, the payment method and two moon settings.
- The upfront payments switch has moved from Features onto Payments.
- **New page: Events.** How long an event for days that have passed is held, whether moon managers may set up events, how far ahead, and which of theirs wait for a director.
- **New page: Moon Planner.** The planner's spacing rules and reminders move out of Notifications onto a page of their own.
- **The settings menu is grouped by task**: Taxes, Moons and prices, Alerts, and Plugin. It says once how settings apply, in place of a global or corporation badge beside each page.
- Fixed: **importing a settings export saved every json setting as text.** The export carries those values as they are stored and the import encoded them a second time, so after an import they no longer read back as what was exported, the notification type switches and their options among them. An import now saves each one exactly as it was exported.
- Fixed: **a settings export with Include webhooks ticked left out the webhook URLs**, though the box warned that the file would hold them. Imported on another install, the file then failed, settings and all, and on the same install it changed nothing. The file now carries each URL, locked with a passphrase as below. A file exported before this still imports: its webhooks update the ones the install already has, which keep their URLs, and the rest are left out and counted in the message.
- Fixed: **every settings export carried the Janice API key and the Slack webhook URL readable**, whether or not webhooks were ticked. They now go into the file only with **Include webhooks and API keys** ticked, along with the webhooks, and locked with a passphrase you choose (AES-256-GCM, with the key drawn from the passphrase). The import asks for it: without it the rest of the file imports and those are left out, and with a wrong one nothing is imported. An import never empties a key or URL the install already has. Files exported before this update hold the key and the URL readable, so keep any you have as safe as the key itself.
- Fixed: **Reset to Defaults also wiped the plugin's own records** from the settings table: the cutover dates that keep the newer ore classes, wallet matching and part payments away from what came before them, and when the outstanding digest and other reminders last went out. After a reset a reprice could re-rate old mining under the newer ore classes, and the digest could go out again early. A reset now clears the settings and keeps those records.
- Fixed: **the Pricing page wrote an API key set in the environment into its source.** It now only checks whether one is set.
- Fixed: **changing the billing period on the day could leave half a month unbilled.** Monthly to twice a month after the 16th billed only the second half, and twice a month to monthly found the first half's bill in the way and never billed the second. **Change billing periods today** now works only from the 3rd to the 15th, while the profile has billed none of the month; otherwise the new period starts on the 3rd, like any other change, and the page says which profiles wait. A change made on the 1st or 2nd starts on that month's 3rd rather than next month's. A corporation added part way through a month keeps its members on the period they were billed on until then, and a settings import changes periods by the same rule.
- Fixed: **the Reset button on the Dashboard settings page read `mining-manager::settings.reset`** instead of Reset.
- Fixed: **a page switched off under Settings, Features gave a server error** rather than sending you to the dashboard with a note that it is off. That was Events, creating an event, Moon Extractions and Reports. Analytics sent you back saying it could not load its data.

### Ore Valuation

- **Every ore is valued by the minerals it refines into, and gas at its own price.** That was already the default. The hidden setting that could value ore at its raw market price is gone, and so is Use Refined Mineral Value, which only chose the figure the Extraction Simulator and Find Moons showed first: they lead with refined value, which is what tax is worked out on. An install that valued ore at its own price keeps that for mining up to the day of the update, even when it is priced again.

### Mining Ledger

- Fixed: **a member's own mining vanished from the Mining Summary when a corporation was picked.** The filter matched the corporation that owned the structure the mining happened at, and personal mining has none, so it only ever showed under All Corporations, beside a Total Tax that still covered each miner's whole month. The page now opens on **All mining**, which counts a corporation's miners the same way as the dashboard and Analytics, every ore wherever they mined it, so the value, Total Tax and the ore, volume and system columns all cover the same mining. Past months still come from the finalized summaries, filtered to those miners. Found by [Nauclerus](https://github.com/Nauclerus) in [#7](https://github.com/MattFalahe/Mining-Manager/pull/7).
- **At our moons**, a second view of the Mining Summary: the moon ore a corporation's refineries recorded, by miner, non-members included, with how much of it was R4 to R64. It opens on your Moon Owner Corporation, and directors can pick another refinery owner or all of them. Personal mining is not in it, since nothing in it says whose moon it came off, and it shows no tax, since a bill covers a member's whole month. Based on an idea from [Nauclerus](https://github.com/Nauclerus) in [#7](https://github.com/MattFalahe/Mining-Manager/pull/7).
- The corporation filter on the Mining Summary is shown to directors only. Members see their own mining either way, and the line under the two views says so in their terms.
- **An Ore filter on All mining**, with the slices the Analytics Performance Charts use: moon ore from our moons, other moons or all moons, regular ore, ice, gas, abyssal or triglavian. Total Tax follows the filter, worked out from each day's per-ore breakdown, so it reads the tax on that ore alone. Moon ore from other moons is never taxed, so that slice shows none. A filtered month is worked out from the ledger rather than the finalized summaries, which hold a month as one figure.
- **On twice-a-month billing the Mining Summary shows a period at a time.** A switch above the filters steps back and forward a half month at a time, picks either half or the whole month, and never offers a period that has not started. The page opens on the half we are in, and a month gone by opens whole. The whole month shows each half's tax under Total Tax, and the total is the two added together, since each half is its own bill. On monthly billing nothing changes.
- **My Mining follows your tax periods.** It opens on **This period**, with **Last period** beside it, both following your own tax profile, so halves of the month when it bills twice a month. The rolling windows are named for what they are: 7 days, 30 days and 12 months. Tax Paid and Tax Outstanding count the bills that cover the days shown, each counted whole, and a period with no bill yet says when its bill goes out instead of showing the estimate as owed. The last tile is what to pay next, whatever period is shown: the overdue total when anything is overdue, otherwise the next bill and when it is due. It replaces Sessions, which always said the same as Active Days.
- Fixed: **Tax Paid and Tax Outstanding on My Mining only counted bills whose month started inside the period picked.** The last 30 days could leave out an overdue bill for the second half of the month before, and a week with no such bill showed that week's estimate as if it were owed.
- **My Mining's Mining Trend can split each day by kind of ore.** A Total / By type switch above the chart stacks each day's moon ore, regular ore, ice, gas, abyssal and triglavian, and your browser remembers which you picked. The note under the chart now says what it shows: the value mined each day over the period picked, where it used to say quantity over a month.
- **My Mining's Ore Distribution has the same switch.** By ore shows your top ten ores with the rest as one Other ores slice, so every slice is a share of everything you mined, and By type shows the same mining by kind of ore. Your browser remembers this one too.
- Fixed: **the percentages in My Mining's Ore Distribution tooltips came out as NaN.** The values were added up as text, and they were only ever shares of the top ten ores.
- **A character's ledger shows its tax.** Each row has the tax on it and the rate, from the same daily figures the bills are built from, so a row follows whatever taxed it: from the update on, the profile of the corporation the character was in that day, and Global for a character from outside. A **Tax on this mining** card lists what was taxed by kind of ore and rate, and what was not and why, such as ore the profile leaves out, moon ore still waiting for a refinery's report, a copy of mining a refinery has already counted, or mining that arrived after its period was invoiced. On a day already billed the rows come to what was billed: a row that grew after the bill shows only the tax its billed part was charged, says that part of it arrived after invoicing, and the rest is listed as not taxed. **Taxed only** narrows the page to the taxed rows, and the Tax column sorts.
- **The character ledger has the same periods as the rest of the ledger.** This month and Last month, with This period and Last period on twice-a-month billing, a step back and forward, and either half or the whole month. Opened from the Mining Summary it shows the period the summary was on, and its totals gain an Estimated Tax.
- Fixed: **a main opened from the Mining Summary's every-character view brought their alts along.** The row was for that one character, and now the page is too.
- Fixed: **notes on My Mining, Tax Balances, an invoice's page and a theft incident were barely readable on dark themes.** They used AdminLTE's white callout, on which the plugin's light text all but disappears. They now have a panel of their own that reads the same on any SeAT theme, light or dark.
- Fixed: **the event discount under Total Tax never showed** on the Mining Summary. Only the daily summaries keep it, and the page never read them for it.
- A past month the Mining Summary works out from the ledger, which the At our moons view always does, says *From the ledger* rather than *Finalized*.
- **The old ledger list page is gone.** Since before 1.0.0 the Mining Ledger page has been the summary, but the list it replaced stayed in the code, and no release ever linked to it. Its export, delete and bulk delete endpoints went with it, since nothing else called them. A single entry's details stay at their own address, which nothing links to either, and their tax labels now read properly.
- Fixed: **one refinery row that failed to import held back the rest of the run.** `process-ledger` stopped at the first error, before rebuilding the day summaries of the rows it had imported and before looking for jackpot ore, so a row that kept failing kept every miner's daily figures and the jackpot check from updating. The rows that go in now get both, and the run still reports the failure.
- The Reprocessing page colours each kind of ore as every other page does: moon ore yellow, regular ore grey, ice cyan, gas green.
- Fixed: **refinery mining could cut or delete a pilot's mining in another system.** When a pilot mined the same ore at one of your refineries and somewhere else on the same day, the import took the refinery's share off whichever of their personal rows it found first. When that was the other system's, the mining there was cut or deleted and the refinery mining was counted twice. It now takes it off the row in the refinery's own system. Rows already imported stay as they are.
- Fixed: **a pilot's mining in another system was never imported once a refinery had reported the same ore for them that day.** `import-character-mining` held back SeAT's figure for every system as soon as any refinery row existed for the pilot, ore and day, so mining elsewhere that reached SeAT after the report never reached the ledger. Now only the refinery's own system is held back, or every system while SeAT has not placed the refinery in one. Days the import has already left behind stay as they are.
- Fixed: **`process-ledger` could miss refinery reports, and miss the same ones run after run.** It read them a page at a time sorted by refinery alone, and a refinery has many reports, so the order could change from one page to the next: some were read twice and others not at all, and mining could reach the ledger days late. Every run now reads every report.
- Fixed: **a pilot's moon mining could stay in the ledger twice.** A refinery's report can still be partial when the import first meets it, and only that part came off the pilot's personal row. When the report caught up, the rest stayed behind as a copy, because the nightly clean-up only removed a row that exactly matched the report. The clean-up now works each row out from SeAT's full figure for that pilot, ore, day and system: a row the refineries account for in full goes, and a row they account for in part is set to the rest. It covers the last 4 days, leaving today out, and days already on a bill stay as they were.

### Dashboard

- **On twice-a-month billing the dashboards show the current tax period.** The member dashboard and both tabs of the director dashboard show a **Current Tax Period** card above Current Month, with the same boxes for the half of the month we are in. On the corporation tab, Tax Collected for a period not billed yet says when its bills go out. On monthly billing nothing changes, since the card would only repeat the month.
- The tax box on the dashboards is called **Estimated Tax** on both, since it is the tax on the mining shown, worked out every day. The director's personal tab called it Tax Owed, and the member dashboard Tax ISK.
- Fixed: **the mining tax banner at the top of the dashboards was barely readable on light themes.** It was a faint tint over the page with light text on it. It is now a panel of its own, red once a bill is late and amber before, that reads the same on any SeAT theme.
- Fixed: **Top Miners left out alts, and sometimes whole accounts.** Each board took the 30 characters who mined most and only then added alts to their mains, so an alt below that line was missing from its account's total and from the alts badge, and an account of many smaller miners could miss the board altogether. On a busy corporation the same player showed a different alt count from board to board, and the order could be wrong. Every member's mining now counts, and the badge counts the account's other characters who mined, whether or not the main did.
- Fixed: **ore newer than SeAT's static data showed as "Unknown Ore" and its type id** on the dashboard's ore charts, a bill's breakdown and My Taxes, and kept doing so after the static data was updated, because each day keeps the ore names it was worked out with. They now show the name the static data has now, so updating it names the ore on days already worked out as well. Reported in [#9](https://github.com/MattFalahe/Mining-Manager/issues/9).

### Analytics

- Fixed: **Analytics counted every alt as a miner of its own.** Unique Miners, Avg per Miner and the miner counts by system, day and ore, on Analytics, the Compare page and Moon Analytics, now count players, a main and their alts once, as the Top Miners boards do. So does Active Miners on the director dashboard. The REST API's `unique_miners` still counts characters, as before.
- Fixed: **Compare on Analytics gave a server error whenever it compared two periods**, which is what it does unless told otherwise. Its Detailed Comparison table now lists the top ores and systems by value, the two periods side by side with the difference and the change. Every change on the page runs from Period 1 to Period 2, so the form now starts with the earlier 30 days as Period 1, where it had the last 30.

### Tax Calculation

- Fixed: **working out one character's tax used the calendar month and that character alone.** Calculate Taxes with a character picked, and `calculate-taxes --character_id`, added up the whole month for that one character, applied the thresholds to that figure, and looked for the bill starting on the 1st. On fortnightly periods the second half's bill was never looked at and the first half's could be offered the whole month's tax, and a main's figure left out their alts. It now works out the account the character belongs to, main and alts, for the period asked, exactly as the nightly calculation does: an issued invoice is left as it stands, and an account with no bill for that period yet gets one, as the nightly run would have made it. `--character_id` also follows `--recalculate` now, so an existing bill is only worked out again when asked.
- Fixed: **`calculate-taxes --force` run on the 29th to the 31st could bill the month it was run in** on a monthly install, when the month before was shorter, instead of that month before.
- Fixed: **a member who left could be taxed at guest rates for mining done as a member.** The daily tax figures used the corporation a character is in when a day is worked out, so a day rebuilt after they left, by late refinery data or a reprice, was re-rated at guest rates, and a bill not sent yet would carry that. Each day is now taxed under the corporation the character was in that day, from SeAT's corporation history; on the day they move they count as a member. Bills already sent keep what they charged.

### Tax pages

- **An invoice shows only what it taxed.** The Mining Breakdown on a bill's page lists the mining that carried tax, character by character and ore by ore, at the rate it was taxed at, where it used to list everything mined in the period, untaxed ore included. A new **Tax by category** card adds it up by kind of ore, moon ore by rarity from R4 to R64, with each one's share of the bill. The first box reads **Taxed Value**, with what was mined in the period under it. When the rows and the bill disagree, the page says by how much and, where it can tell, why: the minimum tax, an adjustment made by hand, a bill worked out before its period ended, or days worked out again after it went out.
- The banner on the tax pages about a queued change of billing period shows each player their own profile's change, and an admin every profile's.
- **Tax Overview splits members' and non-members' bills by the profile that made each bill**, which every bill now records. A member who leaves no longer takes their bills over to the non-members, and a member of any configured corporation is marked as one, not only the Moon Owner's. Bills made before this update record nothing and go by the corporation their main is in now, as before.
- **Bills, payments and balances show the exact amount, cents included,** wherever they appear: Tax Overview, a bill's page, My Taxes, Tax Codes, Wallet Verification, Balances, the dashboard banner, My Mining, and the Tax Owed in theft messages. Totals, values and estimates stay in whole ISK, the Tax Generated message's total among them. The Copy buttons hand over the exact amount, which EVE takes even with the wallet set to hide cents, and a bill's page and My Taxes say that anything within 1 ISK of the bill counts as paid, for anyone typing the amount in.
- Fixed: **an invoice's breakdown could disagree with the bill.** It merged an ore's taxed and untaxed mining into one line, at the rate of whichever came first, so a taxed ore could read 0%, and it counted every character on the account, even one with a bill of its own for the same period.
- Fixed: **the Tax Codes page showed each code with the prefix in the settings rather than the one it was made with.** Where the two differed, the copy button copied a code no payment would match. Codes made by hand on that page now keep their prefix as well.
- Fixed: **a failed wallet rescan or payment check showed `mining-manager::taxes.verification_error`** instead of a message.
- Fixed: **a bill marked paid by hand could stay Partial over a few hundredths of an ISK, and be reminded every day.** Mark as Paid filled in what was left rounded to whole ISK, and only counted the bill paid when the payment covered all of it, so a bill ending in .01 to .49 was left that fraction short. It now counts a bill with less than 1 ISK left as paid, as payments matched from the wallet always have, and fills in what is left to the hundredth. Bills already left Partial this way stay so; Change Status to Paid on the bill's page settles one.
- Fixed: **on Tax Overview, Mark as Paid, Send Reminder and Delete did nothing on any row past the first page.** The buttons were wired up as the page loaded, when only the table's first page is there, so a row reached by paging or the search box had buttons that did nothing. Ticking such a row did not bring up the bulk actions either.
- Fixed: **a bill set to Exempted showed no status** on Tax Overview, its own page or My Taxes. It now reads Exempted, and like a waived bill it never turns overdue and is not counted as billed.
- Fixed: **Tax Overview's Grouped by Account view grouped only the page shown**, and lost its groups at the next search or sort. Going back to the flat view also left some bills hidden on later pages. It now groups every bill the search matches.
- Fixed: **Remind All Unpaid on Tax Overview only reminded the bills on the page shown.** It now reminds every unpaid bill in the list.
- Fixed: **Download Receipt on My Taxes gave an error for every paid bill** instead of the receipt. The receipt now downloads, with the bill's payment code as its pages show it, prefix included.
- Fixed: **My Taxes' mining breakdown could show a rate the ore was never charged.** Each ore was one line, its untaxed mining included, at the rate of the first day read, so a taxed ore could read 0%. Each rate an ore was taxed at now has a line of its own, showing what it was charged on average, events included, and its untaxed mining another.

### Theft Detection

- **Theft is a non-member mining your moons with a bill left unpaid too long, or at all while the Global profile keeps non-members out.** **Days Overdue Before Theft**, a new setting under Features, is how far past its due date a bill can be: 15 days by default, where before any overdue bill counted. Members are never flagged.
- **One incident per player.** A player is a SeAT account, main and alts, or the character alone when SeAT does not know it. The incident is named after the character caught mining, and each night the previous day's mining is added to it, each day once.
- **`detect-theft` runs every night** instead of on the 1st and 15th. The old schedule entry is replaced on update.
- Members with two or more overdue bills are no longer put on the theft list as tax delinquents. Their overdue bills are for the reminders and the outstanding digest. Incidents already raised that way stay, and come off the list once nothing on the account is overdue.
- Fixed: **notifications for new theft incidents were never sent.** `detect-theft --notify` looked for incidents the scan never handed back, so only Active Theft alerts ever went out. New incidents now send Theft Detected, or Critical Theft when critical, with the reason in the message.
- Fixed: **every scan raised another incident for the same miner and took it off the list straight away.** Incidents were tied to the scan's own fifteen days, so each run opened a new one, and the paid check only looked for bills inside those days, so it found none and marked them paid. A player now keeps one incident until nothing on their account is overdue.
- Fixed: **an alt mining while their main's bill was overdue was never caught.** Bills sit under the main and were looked up under the miner. They are now looked up across the whole account.
- Fixed: **the 6-hourly check could not see new mining.** It compared the day the mining happened, which is only a date, with the last six hours. It now goes by when the ledger recorded the mining, and says what the player has mined that day so far.
- Fixed: **characters SeAT has no record of were treated as outsiders** whatever their corporation, and mining at refineries the moon owner does not own was counted. Characters are now placed by corporation, SeAT's affiliation first and the plugin's lookups after, and only the moon owner's refineries are watched, the same ones tax covers. A character nobody has placed yet is left out until the lookup places them.
- Fixed: **running the Theft Detection tab on the Diagnostic page took players off the theft list.** It now only reads: the rules in force, who the next run would take off the list, and for one character, whether their mining would open an incident and why.
- Fixed: **an incident's mining history showed no value or location.** It now lists every character the incident counts.
- Fixed: **a member who left could be put on the theft list for mining done as a member.** Theft judged all of a player's recent mining by the corporation they are in now, so leaving made the days before look like a non-member's. Only days mined from outside the member corporations count now, by the corporation the character was in that day.
- The active thefts banner on the theft page says what it means: how many players on the list have been seen mining again.
- The `mining.theft_detected` event sent to Manager Core carries a `reason`, `overdue_tax`, or `guest_mining_off` while non-members may not mine, and its period is the mining the incident counts.
- Incidents raised before this update only gain mining from the day it first runs.
- The **Grace Period Before Overdue** setting is now **Grace days**, on Billing, which says what it does: it lengthens how long payment codes stay valid, and dates bills saved before due dates were recorded. It never decided when a bill turns overdue or when mining counts as theft.

### Moon Extractions

- A cancelled extraction's moon rig record is no longer refreshed every two hours until the time its chunk would have arrived. The chunk never comes, so the record stays as it was when the cancellation was picked up.
- Fixed: **a jackpot could be announced twice**, when a member reported it at the moment the refinery import or the daily scan found it in the mining. Whichever marks it first now sends the only ping.

### Notifications

- **One message says the move happened**, to the webhooks that take Price Provider Trouble or Moon Scan Missing, with what changed and a link to the report. It goes out once. Until it has, admins see the same on the settings page and the director dashboard, for two weeks after the update. A new install, or one with no Moon Owner and no corporation settings, had nothing to move and gets neither.
- The Discord ping test on the Diagnostic page follows each notification type's own ping settings.
- Fixed: **the Outstanding Mining Tax digest usually came every 8 days rather than 7.** The check compared the time to the second with when the last digest went out, which is a little after its run starts, so a week later the run was usually a few seconds early and waited another day. It now counts days.
- Fixed: **a Metenox cargo alert that failed to send was never sent.** The drill was marked alerted before the message went out, so a webhook that was down missed it for good. It is now sent again an hour later, for as long as the bay stays over the line.
- Fixed: **on PHP 8.1 the plugin stopped with a fatal error wherever it loaded its notification code**, on every release since 2.0.0. That code held a constant in a trait, which PHP only allows from 8.2. PHP 8.2 and newer were never affected.

### Manager Core

- **Manager Core hears about bills, events and reports.** When a bill is paid in full (`mining.tax_paid`, saying whether it was late), when a bill nothing was paid on goes overdue (`mining.tax_overdue`), when an invoice goes out (`mining.invoice_sent`), when an event is announced, starts or completes (`mining.event_created`, `mining.event_started`, `mining.event_completed`), and when a report is made (`mining.report_generated`). Each goes out once, as it happens, from the update on, so plugins such as HR Manager can follow a member's bills.
- **It also hears how a theft incident or a bill ended.** When an incident closes (`mining.theft_resolved`: resolved, called a false alarm, or taken off the list once nothing is overdue) and when a director lets a bill off (`mining.tax_written_off`, waived or exempted). Both need a Manager Core newer than 1.0.3. An older one does not know them, so they are not sent, and nothing is logged.
- `mining.tax_created` also says what held credit already paid of the new bill and what is left (`amount_paid`, `outstanding`, `status`).
- Fixed: **the second bill of a month could be taken for a repeat of the first.** `mining.tax_created` was keyed on the month and the character, which both bills of a twice-monthly or weekly month share, so Manager Core dropped the second when both were raised within the hour. Each bill has its own key now.
- Fixed: **a jackpot the refinery import found was never announced to Manager Core.** Only the daily scan announced one, and the import finds nearly all of them first. Both announce now, once, and so does a member's report once the mining bears it out.

### Events

- **Events count what you tell them to.** A moon event is set in whole EVE days and can be narrowed to some of your refineries: the form lists each one with its chunks and the days their belts can last, so an event can count one chunk when several arrive the same day. A moon event can count only some rarities, and a special event the ore you tick. **Make an Event** on an extraction's page starts one on its chunk.
- **An event is for everyone, for the members of your corporations, or for one corporation**, and either everyone who mines within its rules gets its rate, as before, or only those who sign up, from when they sign up: moon mining from that day, other mining from that moment. Signing up covers every character on the account and stays open until the event ends. Join used to put your main on the list and change nothing else. On a sign-up event, anyone else's mining still shows on the event page, at the normal rate. My Events lists the events you signed up for.
- **The event page sets out the event's rules**, its refineries and their chunks, and its people by account, each marked signed up, waiting for mining, added, or mined without signing up, with the discount each one got. It adds up the mining by day and by refinery, and says while late refinery reports can still come in.
- **Event pings say what an event counts**: the days, the refineries with their chunks, the ore, who counts and whether signing up matters, with a link to the event page. An event for no one corporation now also reaches every configured corporation's webhooks, not only the admin ones. Four days after an event ends, the webhooks that take Event Completed get its final results, once: what was mined, by how many pilots, the discount given and the top miners. Events that ended before this update get none.
- **Cancelling or deleting an event** takes its discount off every day not billed yet, and bringing a cancelled event back puts it back. Cancel and Bring Back are buttons on the event page; the edit form no longer sets an event's status.
- **Moon managers can set up events** that start far enough ahead, 24 hours by default, but never one that raises tax. Settings, Events decides which of theirs wait for a director's approval, by default only a tax-free one. A waiting event is not announced and counts nothing; a director approves it, or declines it with a reason, on its page, and if nobody approves it before it starts, it does not run. A moon manager can change or cancel their own event until it starts, and a change to its rules the setting covers sends it back to wait.
- **An event for days that have passed is held before it applies.** Only directors and admins can set one up, with a reason, for everyone who mined within its rules, and only back to the first day not billed yet. For an hour by default its page shows what it will count and it can still be changed or deleted; then its discount goes on those days, Event Completed goes out with its figures, and it locks. The hold always ends before the bill run that could bill its days.
- **No event reaches back onto billed days.** A day on an issued bill keeps what it was billed, so the form now refuses one, where it used to accept it and the event then gave nobody a discount for those days.
- **Every event keeps a history**: who set it up, changed, approved, declined, cancelled, brought back or deleted it, when, what changed and why. The events list shows who set each one up and who cancelled it. Cancelling needs a reason, and so does changing an event that has started. A deleted event stays on record in the history.
- **Events lock once their figures are final**: when an event for past days applies, when its final results go out, or when all of its days are on issued bills. A locked event can no longer be changed; an admin can still cancel it, with a reason.
- **Event Review**, a new webhook type for the directors: events waiting for approval, past events held before they apply, and what was decided about them, with an optional role ping. Off on every webhook until ticked, and never by EVE mail.
- **Event mining follows the profiles of the miners it covers.** A corporation's event counts what that corporation's profile taxes, and an event open to everyone counts what any profile taxes. Each miner's discount is still worked out by their own profile. The event form offers the configured corporations.
- The event form no longer offers options that did nothing: a participant limit, a mandatory flag, an organizer, and auto start, since an event always starts at its start time. Editing an event no longer offers to notify participants, which it never did.
- Fixed: **an event's discount missed mining reported after the event ended.** A refinery reports a day's mining only once the day is over, so the last day of every moon event arrived after the event had closed and was taxed in full. On the other days the newest figures could be taxed in full too, as the import worked out a day before the event had recorded them. Events now keep gathering for four days after they end, and every day whose event mining changes has its tax worked out again at once. A day already on an issued bill keeps what it was billed. An event made more than 30 days before it ran was never gathered at all; it now is.
- Fixed: **changing an event's rate left the days already worked out at the old rate.** Only days worked out again afterwards got the new one. Every day of the event not billed yet is now worked out again at once.
- Fixed: **an event set up after its days had passed was never counted.** It went from planned to completed in one go without being gathered, announcing a start for days already over and a completion with nothing mined. It is now gathered as it completes, so Event Completed carries what it counted, and it announces no start.
- Fixed: **Update Data on an event page counted every miner in the event's dates**, whatever the event's type, place or corporation, and filled its participant list with them. It now gathers the event by its own rules.
- Fixed: **narrowing an event never took anyone off its participant list**, so its totals kept pilots who no longer counted. Their discount did go. Signing up is now kept apart from who mined, so the list follows the event.
- Fixed: **a constellation or region event could not be saved**, as its location was checked against the list of solar systems.
- Fixed: **times typed in local time were saved as EVE time** when creating an event.
- Fixed: **Event Completed showed the units mined as ISK.** It shows the ISK.
- Fixed: **the event page offered Delete to directors**, who could not delete events. It shows only to whoever may: a director for an event that has never counted, an admin for any event not locked.
- Fixed: **saving an event's edit form could start or end the event again.** The form wrote back the status it showed when it opened, so an event that started or ended while the form was open went back, and was started or ended, and announced, a second time. The form no longer sets the status.

### Reports

- Fixed: **creating a report schedule always failed.** The form never sent the kind of report the schedule needed, and the error came back as a page of JSON. A schedule now reports on the period its frequency covers, a day, a week or a month, and the page comes back with the result.
- Fixed: **the reports search box did nothing.** It now finds reports by date or type, and moving between pages keeps the search.
- Fixed: **Export on Reports showed a page of JSON instead of the file.** The file now downloads, and an export that cannot be made comes back to the page with the reason.
- Fixed: **the Miner Statistics export failed as CSV or PDF**, and as JSON held only the top ten miners. It now has a row for every miner in the period, in all three formats.
- Fixed: **a PDF export of a long period ran out of memory and ended in a server error**, a month of Mining Activity among them. A PDF now holds up to 200 rows, and a bigger export is turned down with its row count; CSV and JSON take any size.
- Fixed: **`generate-reports` ended with 0 miners, no tax collected and its top miners as "Unknown: 0 ore"**, whatever the report held. Its closing summary looked for the figures where an early version kept them. The report, its page and its Discord message had them right, and the summary now shows the same.

### Import and Export

- **Settings files are format 3, and import on 3.0.0 or later only.** A file exported before the move is refused after it, since its global moon rates were what members paid and are now what non-members pay. The other way round, 2.x refuses a file exported from 3.0.0 with *Invalid settings format* before writing anything, rather than taking the Global profile's rates for its own. A file from a later version that this one cannot read is refused with the version it needs, and so is a file from another plugin. Exports leave out the plugin's own records and copies nothing reads. An import configures the corporations the file has configured, and leaves out the profile a corporation taken off the list keeps for the month it left in.

### API

- Fixed: **the API's health check said version 1.0.0** whatever was installed. It now gives the installed version.

### Backup and Restore

- Fixed: **`backup-data` left out fifteen of the plugin's tables**, so a backup could not bring back payment allocations, balances held, refunds, the planner's pulls and their history, blueprints, moon claims and the watchlist, the plugin's character lookups, or what the alerts remember having said, which would send them all again. It now takes every table the plugin owns, the new settings archive included. Backups made before this update restore as before, without those tables.
- Tables keyed on something other than an id are written in one go instead of failing part way through and being tried again, and the manifest records the installed version instead of `dev-5.0`.
- Fixed: **`restore-data` emptied a table before reading its backup file**, so a file that was missing or cut short left the table empty. Every file is now read before anything is touched, and nothing is restored when one cannot be. Each table is emptied and refilled in one go, so a row the table refuses puts back what was there.

### Commands

- `initialize` checks the rates in every tax profile, and points at Settings, Setup and Tax profiles rather than the pages that have gone.
- Fixed: **`initialize` called a step complete when it had been skipped**, because its feature was switched off or a scheduled run of the same command was going. It now waits for a run that is already going, says which steps were skipped and why, and lists them at the end.
- Fixed: **`finalize-month` held the whole month in one transaction**, keeping every summary it touched locked against the refinery import until the last character was done, and a character that failed part way kept what it had written. Each character is now finalized on its own, and one that fails is put back as it was.

### Scheduled Commands

- An old scheduled `verify-payments` run without `--auto-match`, left behind on installs that ran a version from before 1.0.0, is removed on update. It only reported what it would match, and it held the lock the real matching run needs five minutes later.

### Diagnostics

- **Settings Health checks the new layout**: who each tax profile taxes, every profile's rates, moon ore choice, billing period and code prefix, and every row of the settings table against the place it is read from. It lists the profiles side by side, every install-wide setting and the records the plugin keeps for itself.
- **Tax Trace shows who taxed each day** and builds the month's days again with the code billing uses, in place of the old recalculation at today's prices, so a difference is exactly what a rebuild would change. Each bill of the month is checked against its own period, both halves of a twice-a-month month included.
- Health Checks lists the tax profiles, and the Valuation Test shows what each profile charges. The Master Test checks the Moon Owner, runs the Settings Health checks and matches the upfront keyword against every profile's code prefix.
- The Master Test no longer checks that the moon value shown matches the value taxed. They can no longer differ.
- The Event Diagnostic says whether the event tables from 000041 and 000042 are in place, and what events do until they are.
- The Planner card checks moon blueprints: that their tables are in place, and whether any of their pulls are on refineries the corporation no longer owns.
- **Help has an Admin Diagnostics section of its own**, shown only to admins, since nobody else can open the page. It says where the page is, links to it, and says what each tab does and when to use it. It used to sit under Commands, where everyone could see it.
- Fixed: **testing a price provider on the Diagnostic page switched the plugin over to it while the test ran**, so anything pricing at that moment used it, and how the test went counted towards the provider's status and alerts. The test now asks that provider directly and changes nothing.
- Fixed: **the Valuation Test said its price came from the cache whenever the ore had a cached price**, though it had just asked the provider for it. It now says who gave the price: the provider, the provider at Jita, the fallback provider standing in, a cached price kept while the provider is down, or SeAT's own. The cached price and its age are listed beside it.
- Fixed: **Test Data's Cleanup left rows behind for its characters**: the daily and monthly summaries built from their mining, their event rows and the name lookups for them. Cleanup on the Diagnostic page and `mining-manager:generate-test-data --cleanup` now remove those too.

### Tests

- Unit tests for the sums and rules, and checks on the source itself: Blade directives closed the way Blade reads them, language keys, routes and views that exist, migrations named as they should be, the docs keeping up with the commands, and nothing but the test data tools writing to SeAT's tables. They need no SeAT and no database, and run on every push on PHP 8.1 to 8.4.

### Schema

- **000038** adds `mining_manager_settings_archive`, copies every settings row into it and moves the settings into tax profiles, in one transaction. Its `down()` puts every row back.
- **000039** clears retired settings and copies of install-wide settings saved under a corporation, after archiving each row. Tax profile rows and keys the plugin does not know are left alone.
- **000040** adds `tax_profile` to `mining_taxes`, the profile that made each bill. Existing bills are left empty.
- **000041** adds what events need for their rules: `participation`, `members_only`, `ore_categories` and `results_sent_at` on `mining_events`, `qualifies` on `event_mining_records`, and two tables, `mining_manager_event_moons` for the refineries an event is narrowed to and `mining_manager_event_signups` for sign-ups. Existing events read exactly as before.
- **000042** adds `applies_at` and `locked_at` on `mining_events`, `notify_event_review` on `webhook_configurations`, and `mining_manager_event_history`, one row per thing done to an event. Existing events start with an empty history.

## [2.0.5] — 2026-10-19 — The Ecosystem Era: Rotations and Rigs

Moon pulls, planned rather than placed one at a time. A blueprint lays a whole rotation over the planner, the planner warns when two pulls on one refinery are too close, marks a refinery's final pull before it moves, and says when a drill has been left idle or a moon has nothing planned. A refinery's moon rigs now set its chunks' mining window and yield wherever the plugin times or values a chunk, and a chunk's value is settled when it fractures. Around that: a banner on the Mining Dashboard for tax still owed, part-paid bills that keep their payment steps, a fallback price provider, miners SeAT does not know named and counted on every page, and a run of notification switches that now save.

> Mental model: the planner records what you intend and the game records what happened. A blueprint writes ordinary planned pulls, the planner warns rather than blocks, and nothing it does reaches a pull that is already running or already in the past.

**Backwards compatible.** Seven new migrations, `000031` to `000037`, none of which alters or drops a column or touches a row that already exists, and no new ESI scopes: the moon rigs are read from SeAT's copy of the corporation assets, which the usual Director token already covers. Invoices already issued keep their totals and days already invoiced stay as they are. Every new notification is off until you tick it on a webhook.

**After updating**, a few switches need a look, because they never saved before:

- On each webhook, tick Price Provider Trouble, Outstanding Mining Tax, Extraction at Risk and Extraction Lost again if you had them ticked.
- Tick Metenox Cargo Bay Full on the webhooks that should get it. Until you do, it goes nowhere.
- Under Settings, Notifications, set the master switch and role ping for Moon Chunk Unstable, Extraction at Risk and Extraction Lost again if you had changed them, and tick New Invoices Announcement and Metenox Cargo Bay Full in the Slack list if you want them there.
- Moon Chunk Unstable and Extraction Started start going out again. In the first minute, any extraction started in the last three days that was never announced gets its Extraction Started notice, once, unless Manager Core's fast-poll handles those.

**Members lose the Extraction Simulator.** It has moved to the Moon Planner section and is for Directors, Admins, Moon Managers and Moon Finders. Give Moon Finder to anyone who should keep it.

### Moon Drilling Rigs

- **A rigged refinery's chunk gets its longer mining window.** A Moon Drilling Stability rig on an Athanor, or a Moon Drilling Proficiency rig on a Tatara, keeps the belt mineable for 72 hours after it fractures with Tech I and 96 hours with Tech II, instead of 48. Mining Manager now follows that everywhere it times a chunk: the chunk stays ready, the Moon Chunk Unstable warning comes 2 hours before the longer window ends, the calendar and the extraction page count down to the right time, and the jackpot, ledger, archive and Moon Analytics windows reach the end of the belt. The 2 hour unstable tail after the window is unchanged, and so is everything about an unrigged refinery. Also pointed out by [Nauclerus](https://github.com/Nauclerus) in [#8](https://github.com/MattFalahe/Mining-Manager/pull/8).
- **Which rig a chunk had is read from the chunk itself.** EVE schedules a chunk to fracture on its own 3 hours after it arrives, 3h 36m with a Tech I rig and 3h 43m with a Tech II, so that time says which rig pulled it. A rig swapped afterwards does not change a chunk already on its way, and it works for refineries whose fittings SeAT cannot see, such as another corporation's.
- **Each extraction keeps a record of the moon rigs it was pulled with**, read from the refinery's rig slots in SeAT's copy of the corporation assets and updated until the chunk arrives. That needs a Director token with the corporation assets scope; a spare rig sitting in a hangar does not count, and a look that cannot see in never replaces one that could. Extractions from before this update have no record, and nothing is guessed for them.
- **The Moon Chunk Ready notification and the extraction page show EVE's own auto-fracture time** rather than arrival plus 3 hours, and the page says how long after arrival that is.
- **The extraction page shows the moon rigs behind a chunk**, under its status: which rig set its mining window, and the yield rig with roughly how much of the chunk it added, worked back out of the game's own figures (the chunk's volume already includes the bonus). A Tatara's one Proficiency rig covers both. On an Athanor whose fittings SeAT cannot see, the yield is shown as unknown rather than guessed.
- **The simulator takes moon rigs into account.** Pick an Athanor, with Moon Drilling Efficiency and Stability each at none, Tech I or Tech II, or a Tatara with Moon Drilling Proficiency. It starts from what is fitted on our refinery at that moon, read from SeAT's assets or, when SeAT cannot see them, from that refinery's latest chunk, and says what the fit does: the yield it adds to the volume and value, the mining window, and when the chunk fractures on its own. Pick something different and a banner says what is really fitted, so a what-if is never mistaken for the real thing. Find Moons and the quality ratings still value the moon on its own, as a rig belongs to the refinery, not the moon.
- **A chunk's ore figures follow the game's latest count.** They came from the Extraction Started notice and stayed there. They now come from the newest of the four notices that carry them, Extraction Started, Extraction Finished, Laser Fired and Automatic Fracture, so whatever the game changed while the chunk was on its way, a yield rig fitted or taken off included, reaches the extraction's value and Moon Analytics. The extraction page lists each notice's total and whether it changed. Archived extractions are left as they are.
- **Moon Analytics marks the rigs.** In the monthly table a cog after a refinery's name shows the moon rigs fitted on it now, and a cog beside the extraction count shows how many of the month's chunks were pulled with rigs, with each chunk's rigs and what they did on hover. A chunk is marked from its own timer and its record, so a rig fitted or pulled later never changes how an older chunk is shown. The per-extraction view says the same for its chunk, with what is fitted now beside it, and the extraction picker names each chunk's rigs.
- **Diagnostics checks the moon rigs**: how many of the Moon Owner Corporation's refineries SeAT can see into, which have a moon rig, and any whose fitted rig differs from the one their latest chunk was timed with, which is expected for a while after a swap. `mining-manager:diagnose-extractions` lists each refinery's moon rigs and the rig its latest chunk was timed with.

### Moon Extractions

- Fixed: **an extraction's value could trail its ore by hours.** The value was cached per extraction for the price cache time (4 hours by default) whatever was in the chunk, so when a newer notice changed the ore, the stored value, the extraction page, the lists and the calendar kept the old figure until the cache ran out. The twice-daily recalculation before arrival got that cached figure back as well. The cache now follows the chunk's ore, and the recalculation prices for real.
- **A chunk is read again and priced when it arrives and when it is fractured.** At arrival, before the value at arrival is kept and the Moon Chunk Ready notification goes out, and as soon as a fracture is found, by the laser or on its own, Mining Manager reads the chunk's ore from the newest notice and prices it there and then instead of waiting for the next import. The extraction page, Moon Analytics and the archive follow from there.
- **A chunk's value is settled when it fractures.** The import priced every extraction again on each run for a week after its chunk fractured, long after the belt was gone, and the extraction page, the lists and the calendar priced it again at today's prices as well. Now the price taken when the chunk fractures, by the laser or on its own, is its last: every page, Moon Analytics and the archive keep that figure, along with the ore it was priced from. When no fracture notice turns up, EVE's auto-fracture time stands in. A chunk that could not be priced at all then gets its first price as soon as there is one, and keeps it. A jackpot found afterwards still doubles the value shown. `mining-manager:backfill-extraction-notifications` leaves a settled chunk alone and says how many it skipped. Chunks that fractured before this update settle at their next import.
- **A moon with no scan in SeAT still gets its ore list and value.** The ore list came from the moon's scan alone, so a moon nobody had scanned into SeAT showed no ore, no value and nothing in Moon Analytics, although the game's notices list every ore in the chunk with its volume. When there is no scan, the ore list now comes from the newest notice, and an ore the scan misses gets a line as well. Moons that are scanned keep the scan's figures. Diagnostics lists moons with extractions but no scan, since the simulator, Find Moons and the quality ratings still need one. The extraction page says so in an amber banner, that the scan is missing and the chunk's ore comes from the game's notices, with a link to add the scan. The simulator opens with a red banner naming every moon one of your refineries sits on that has no scan, since its moon box can only offer scanned moons.

### Moon Planner

- **Pulls too close together on one refinery.** An extraction takes at least 6 days, and the next one can only be started once the chunk is in, so two pulls on one refinery less than a week apart are unlikely to both happen. The planner now says so: adding or moving a pull asks first and lists them, the blueprint preview marks each line that lands that close, and a **Pulls too close together** banner lists every such pair on the calendar, with a yellow ! on the planned pulls, however they got there. All of these are warnings, not blocks. Auto-fill no longer places a pull that close to another one, real or planned. The spacing is a new setting under Settings, Notifications, 7 days by default, entered in days and counted in hours: a pull on the 1st at 17:00 leaves the 8th at 17:00 clear. The minimum gap check now only looks at other moons, since a refinery's own pulls are covered by this one.
- **Final pulls.** When a refinery is going to be relocated or unanchored, mark its last pull as final on the planner: a planned pull, or the extraction already set in game. Pulls planned after it are listed, and removed once you confirm. Nothing can then be planned after it, by hand, by auto-fill or by a blueprint. Pulls before it can still be added, and moved one at a time rather than carried along a blueprint. Moons Need Planning and Moon Not Rescheduled leave the refinery out, and when its last chunk arrives, Next Extraction Planned says that was the last pull and nothing is planned after it, instead of announcing a next one or guessing one from the refinery's history. If somebody starts an extraction there anyway, the same webhooks are told and the planner marks the refinery until it is resumed. Resume normal operations, on the refinery's card, clears the mark after asking. A blueprint holding the refinery is marked, and cannot be applied or carry changes to the calendar until the refinery is resumed or taken out of it. Only the planner shows any of this: the extraction pages and calendar members see are unchanged, and the alerts about the chunk itself go out as usual. When the refinery later leaves the corporation's structures, Refinery Gone says this was expected, and Moon Scan Missing stops for it once its last chunk has arrived.
- **Only refineries with a moon drill count.** An Athanor or Tatara with no Moon Drilling service fitted is a reprocessing or reaction station, but the planner took every Athanor and Tatara for a moon refinery: it sat on the page as Not planned and Auto-fill projected pulls for it. It is now left out of the refinery list, Auto-fill, the blueprint picker, the reminders and the Diagnostics coverage check. A drill that is offline, out of fuel for example, is still fitted and still counts. Pulls and slots a refinery already had when its drill came off stay where they are, marked, and applying a blueprint skips it until the drill is back. `mining-manager:diagnose-extractions` shows which of your refineries have one.
- **Blueprints**, a new tab beside the planner. A blueprint is a repeating pattern of pulls: which refinery, which weekday, what EVE time, over one to eight weeks. Apply one to the planner from any date, for as many cycles as you ask for, and it writes ordinary planned pulls. The planner could only take one pull at a time before, or a guess from history, and neither matches running a set of moons on set days.
- **Applying shows you everything first.** Every occurrence is listed with its date and refinery, and marked as it will be written, skipped (before the start date, already past, or that refinery is already planned within half an hour), or landing inside the minimum gap of another moon. Nothing is saved until you confirm. The list works itself out as soon as the dialog opens and again whenever you change the blueprint, the date or the cycle count, and when there is nothing to write it says why.
- **Applying a blueprint can take over the weeks it covers.** Normally a day that is already planned is skipped and kept. Tick "Make this blueprint the plan for these weeks" and everything else planned in those weeks goes first, including days the pattern does not use, so replacing a five-day rotation with a three-day one does not leave the other two sitting there. The dialog lists what would be removed and where each pull came from, and asks again before writing. Pulls already running, pulls matched to a real extraction, and anything outside those weeks are left alone.
- **Editing a blueprint offers to carry the change to the calendar.** Pulls it already wrote follow the new pattern: slots that moved move, slots taken out are removed, slots added appear in every cycle still ahead. Anything already matched to a real extraction, and anything in the past, is left exactly as it was.
- **A refinery belongs to a blueprint once.** The picker only offers refineries the pattern does not already use, and the count says how many are placed and how many are left, so a moon cannot be scheduled twice by accident or quietly left out.
- **Every refinery is labelled with its moon's tier**, R4 to R64, in the picker and on the pattern itself.
- **Click a pull in the pattern to change its refinery or time**, or remove it from there.
- **Pulls on a refinery that is gone come off the calendar on their own, once the planner is sure.** A refinery the corporation no longer owns cannot pull, so the pulls planned on it go, whether a blueprint wrote them or somebody planned them by hand. It has to be missing on three sightings at least twelve hours apart first, a day at the very least, and being seen again in between starts the count over, because a structure can drop out of SeAT for an afternoon when ESI or the server has a bad day. If SeAT lists no refineries at all for the corporation, nothing counts as missing. Each refinery that goes sends its own **Refinery Gone** notification, saying which blueprints still hold it, how many pulls went, and why, if the game said (destroyed, unanchored or handed over). A refinery that is still there is never touched, even with its drill unfitted or an unanchor running, since both can change back. Blueprint slots stay where they are until you clear them with the button. Pulls already running, pulls matched to a real extraction and anything in the past are never touched.
- **Moon Extraction Cancelled** notification. When somebody stops an extraction in game before its chunk arrives, the plugin already marked it cancelled; now it says so, with who cancelled it and when the chunk was due, read from the game's own cancellation notice. Same scope as Extraction Started, your Moon Owner Corporation's refineries, and off until you tick it on a webhook.
- **Moon Not Rescheduled** reminder. When a refinery's chunk arrived a while ago and nobody has started the next extraction, a reminder goes out with the moon, how long the drill has been idle and the next pull planned for it. 48 hours by default, then again every 48 hours until something starts; both are under Settings, Notifications, Moon Planner Reminders. It stops when an extraction starts and waits while the drill is offline, and an arrival already archived still counts. Off until you tick it on a webhook.
- **Moons Need Planning** notification: one message listing every refinery with fewer pulls planned ahead than you ask for, counted the same way as the planner's "Not planned" badge, fewest planned and richest moons first, and ending with the total, for example "Total moons that need at least 1 extraction planned: 4". A long list stops at 25 with a count of the rest, so the message always arrives. A refinery whose drill is offline stays on the list, marked as such. It is only sent while something falls short, at most once a day by default; the number of pulls to plan ahead and how often it goes are both under Settings, Notifications, Moon Planner Reminders. Off until you tick it on a webhook.
- **The planner reminders leave out a refinery that cannot pull.** Moon Not Rescheduled and Moons Need Planning check every refinery again before each message, and skip one with no moon drill, one no longer in the corporation's structures, one the game has reported destroyed (even before SeAT's structure list catches up), and one being unanchored with no extraction running, since a new pull could not arrive and be mined in the seven days unanchoring takes. A refinery still extracting while it unanchors is treated as usual. Skipping one never resets Moon Not Rescheduled: when it comes back, after a bad sync, a refuelled drill or a cancelled unanchor, the reminders carry on from where they were instead of starting again at the first. The Settings card lists the rules in short, and Help has them in full under Moon Planner.
- **Pulls planned more than 56 days ahead.** The planner still takes them, but an extraction runs at most 56 days, so such a pull cannot be set up in game straight away. When the chunk before it arrives, Next Extraction Planned says so and gives the time it can be started from, 56 days before it is due, then posts again at that time as **Next Pull Can Be Started**, through the same webhooks. Moon Not Rescheduled waits for that moment too and counts its hours from there, so nobody is reminded about a pull that cannot be started yet. The second message waits while the drill is offline or the refinery is unanchoring, and is dropped if the pull could no longer arrive on time. A next pull guessed from history, with nothing planned, gets the start time but no second message. Right after updating, a pull like this that has already come within reach, with nothing started yet, gets its second message on the first run.
- **Resend Next-Pull Notices**, a button on the planner. It sends Next Extraction Planned again, one message each, for every refinery whose chunk has arrived and whose next extraction has not been started in game, after listing them with their next pull. A pull planned more than 56 days ahead says from when it can be started, as the message on arrival does, and a refinery with nothing planned gets the projection from its history, marked as one. Refineries it has nothing to send for are listed with the reason and left out: moon drill offline, reported destroyed, being unanchored with nothing running, past its final pull, or nothing planned and no history to project from. It changes nothing else; a far pull still gets its Next Pull Can Be Started message when the time comes. For Moon Managers and Directors, like the rest of the planner.
- **Warning marks on the planner and the Blueprints grid.** A yellow **!** on a refinery being unanchored or with its moon drill unfitted, and a red one on a refinery that has left the corporation but whose pulls or slots have not been cleared yet. Hover it for the reason. They sit on the refinery cards, the blueprint slots, planned pulls and real pulls still to come; a pull already done is left unmarked.
- **Planner notifications have their own heading in Settings.** Next Extraction Planned and Moon Scheduled Off-Plan are about what somebody scheduled rather than what a drill did, and they were buried in the middle of the moon list. Same grouping on the Diagnostics test-send list.
- **A refinery that has been unanchored, destroyed or handed over is flagged** in any blueprint holding it, and applying never plans a pull on one. One button clears them out of every blueprint along with the pulls they had planned ahead. It is not automatic: a structure missing from SeAT for a moment during an ESI wobble would otherwise delete a pattern somebody spent time building.
- **Plan from Blueprint** opens on the planner, in a dialog. With no blueprints saved it says so and offers to open the tab that makes one.
- **Moving or removing a pull from a blueprint asks whether to carry it.** Taking the later ones with it moves them all by the same amount, so the pattern keeps its spacing.
- **The planner calendar shows each moon's tier**, R4 to R64, on every pull, the same badge the Blueprints grid and the refinery cards use. Hovering a pull gives the full refinery name and its moon, which the calendar cells are too narrow to show.
- **Today is the same amber on the planner calendar as it is on the extraction calendar.** A ten percent blue tint on a blue-grey grid was invisible, and today is the cell you look for first.
- The **Plan Pull** refinery dropdown is sorted by system, then by name. It was in the same order as the cards down the side, which is useful there and no use at all when you are looking for one rig in a list.

### Extraction Simulator

- **Moved to the Moon Planner section, and no longer for members.** It sits beside the planner and Blueprints and opens for Directors, Admins, Moon Managers and Moon Finders, the same people as Find Moons, which now lets Admin in as well. Members had only half the page without Find Moons, and no use for it, so the tab is gone for them and its pages refuse them. A Moon Finder has no planner, so Moon Planner in the sidebar takes them straight to the simulator, with only the tabs they can open. The Moon Extractions pages no longer carry the tab.
- **Corporation income: a refinery against a Metenox.** For Directors and admins, a simulation ends with what the moon would earn the corporation over the same days. A refinery earns the tax members pay on what they mine, at the members' rates, with the tax selector, Moon Owner Corporation and value that the invoices use. A Metenox Moon Drill keeps everything it drills: the same extraction rate, reprocessed on the spot at 40%, and only the moon materials, since the Pyerite, Mexallon and other minerals in moon ore never reach its bay. Both are shown less fuel, for the period and per day, with what the members keep, how many days of output the Metenox bay holds and what fills it.
- **Only part of a chunk is ever mined**, so a slider sets the share. It starts at the average of the moon's last six archived chunks, or the corporation's last twenty when the moon has none, or the whole chunk when there is no history yet. The card says at what share the refinery comes out ahead, or that one side stays ahead either way.
- **Fuel is priced by Structure Manager** through Manager Core, at its Fuel Economics prices: the cheapest of the four fuel blocks, and Magmatic Gas. The refinery's Moon Drill burns 5 blocks an hour, the Metenox 5 blocks and 200 Magmatic Gas. This needs a Structure Manager with `fuel.estimate`, 2.0.5 onward. Without one, or with its Economics integration switched off, both sides are shown before fuel and the card says why.
- Moon Managers and Moon Finders do not see the card, and the figures are never sent to them.

### Find Moons

- **Claiming or watching a moon checks the moon exists first.** Both accepted any positive number, so a mistyped id wrote a perfectly good row for a moon nobody has scanned. It rendered nowhere, since the badges are painted onto search results, and it could not be cleared either, because clearing is a button on a result row. It just sat in the table.
- Claiming a moon is now one write rather than two. Closing the previous claim and opening the new one were separate statements, so two people reporting the same moon at the same moment could both close and both insert, leaving the moon with two open claims.

### Extraction Calendar

- **Three months at a time**, a grid per month with its own heading, the same shape as the Moon Planner. The calendar opens on the month you are in plus the two after it, and Week and List are still a click away. A fortnightly moon has its next two chunks outside the current month for half of every month, and finding them meant clicking forward and losing where you were. The single month view is gone, since the first of the three is that month.
- **Every chunk carries its moon's tier**, R4 to R64, worked out from that extraction's own ore rather than the refinery's last known composition. Hovering one gives the full refinery name and its moon, which the cells are too narrow to show.
- **The grid is in EVE time.** It was placing chunks in whatever timezone the browser is in while every time printed on the page is labelled EVE, so a late-night chunk sat on the wrong day for anyone not on UTC.
- Fixed: **Next 7 Days emptied out at the end of a month**, because the page only ever loaded the month you were looking at.
- Fixed: **a cancelled extraction stayed on the calendar.** An extraction cancelled in game and started again showed on both dates, on the Extraction Calendar and on the Moon Planner calendar. Cancelled extractions are left off both now. On the planner an archived cancelled pull also no longer stands in for the plan it never kept, so that plan shows again.

### Settings

- Fixed: **the corporation lists on Settings, General were wrong for everyone.** The Moon/Structure Owner Corporation and Switch Corporation Context pickers read two columns SeAT 3 had and SeAT 5 does not. The database takes a column a subquery cannot find from the query around it rather than failing, so for anyone who had saved their SeAT profile once they listed every corporation SeAT had ever loaded, NPC corporations and ones only seen on a killmail included, and for anyone who had not they listed nothing, so the General tab could not be saved. They now list the player corporations your registered characters are in, plus the moon owner and any corporation with its own settings.
- On SeAT's role page, Mining Manager's permissions now read View, Member, Moon Manager, Moon Finder, Director, Admin, so the two that reach furthest come last. Only the order changed: what each grants is the same, and roles keep what they have.

### Tax Calculation

- Fixed: **the exemption threshold was checked one character at a time.** Help has always said it applies to a main and its alts added up, and the minimum tax already worked that way, but each character was held against the threshold on its own before the bill added them together. Mining spread over alts that each stayed under it came to nothing, however much the player mined in all. The threshold is now checked against the account's total, before the minimum. This applies to bills calculated from this update on; bills already issued keep their totals.
- Fixed: **a mining event's tax modifier missed the event's first day.** A daily summary looked for events that had started by midnight, so an event starting later that day was left out of it: an evening op got no modifier at all, and a longer one lost its first day. Events now count from any time on the day they start. Days already invoiced keep their totals.
- Fixed: **Recalculate on Calculate Taxes could read another corporation's thresholds.** Rebuilding the month's daily summaries left the settings pointed at the last character's corporation, so the exemption threshold and the minimum were read for that corporation instead of the moon owner's. Only installs with per-corporation tax settings could see a difference. Building a daily summary now leaves the settings as it found them.
- Fixed: **Diagnostics' Tax Pipeline check failed whenever a Character ID was entered.** It now shows that character's tax beside the account total both thresholds are checked against, and says whether that total clears them.

### Tax Settings

- **The two ore categories now say what they hold.** Abyssal Ore and Triglavian Ore are easy to mix up, and the confusion runs the wrong way round: the ore from nullsec and wormhole escalations, Bezdnacine, Rakovene and Talassonite, is billed under **Abyssal**. Both rate fields and both Tax Selector toggles now name the ores they cover, and Help has a section explaining which is which, why the Triglavian rate never charges anything (its nine ores are mission and site objective items with no market price and no reprocessing output, so their value is always zero and no price refresh will change that), and where the Abyssal name came from. Nothing about the rates, the categories or the classification changed.

### Pricing

- **A fallback price provider.** When the price provider fails outright (Manager Core removed while it is still the provider, Janice with no API key, Janice or Fuzzwork not answering, Manager Core holding no prices), prices come from a fallback provider of your choice, for the same market and the same buy, sell or split price, so values keep moving on the basis you chose. Pick it under Settings, Pricing: Fuzzwork by default, since it needs no key or plugin, Janice or Manager Core when they are set up, or none. A fallback that cannot price at your market prices at Jita, and so does one standing in for a removed Manager Core, since Manager Core's market cannot be read without it. The notification says so either way. The fallback is only for a provider that is down, never for an ore the provider has no price for.
- Fixed: **a price provider that stopped working outright had its cached prices replaced with SeAT's.** Every refresh fell back to SeAT's own market prices, CCP's average, and wrote them over the cached ones, although Help and the Price Provider Trouble message say the cached prices are kept. When the fallback cannot help either, every cached price now stays as it is until the provider answers again, and only a type with no price at all is priced from SeAT's own market data, so nothing is valued at zero. Moon values and theft detection reached for SeAT too soon in their own ways: moon values once their cached price was older than the cache time, and theft detection, using SeAT's adjusted price, an industry cost basis that can be far from any market, once the cache was a day old. Both now use the cached price however old it is, and SeAT's average only for a type that has never had a price. The provider tests on the Diagnostics page, its cache warm-up and the full system test now say the provider did not answer, where they used to pass on the prices that came back.
- **Price Provider Trouble says what happened and what to do.** It names the fallback that took over and whether it is answering, says when it had to price at Jita, and says when the provider is back. When Manager Core is set as the price provider but is no longer installed, it tells you to install it again or pick another provider under Settings, Pricing, and Settings, Pricing shows the same warning: its provider list cannot offer Manager Core once it is gone, so the page looked set to another provider. Any other failure points you to the Diagnostics page.
- **Settings, Pricing and Diagnostics say when SeAT Database is the price provider**, since its prices are CCP's averages across New Eden rather than what anything sells for at a trade hub, and suggest a market provider such as Fuzzwork. Nothing is changed for you.

### Notifications

- Fixed: **Moon Chunk Unstable and Extraction Started almost never went out.** `check-extraction-arrivals` runs every minute, but it stopped as soon as it found no newly arrived chunk to announce, before reaching either of them, so they only ran in the minute after some chunk arrived. The unstable warning went out only if another moon's chunk happened to arrive in the two hours before it was due, and Extraction Started, when Manager Core's fast-poll is not handling it, went out late or not at all. Both now run every minute. This goes back to 1.0.2.
- **Moon Scan Missing**, a new notification. A moon's scan in SeAT is where Mining Manager gets its ore. Without one, a chunk is valued from the game's notices instead, but only once the first notice is in, and the simulator, Find Moons and the quality ratings cannot see the moon. Moon Scan Missing lists the moons your refineries drill that have no scan, once when a refinery with a moon drill is found on one, once when an extraction starts there and once when a pull is planned there. Switch on its daily reminder under Settings, Notifications to have every moon still missing a scan listed once a day as well, until it is scanned. A refinery that has never run an extraction has no known moon yet, so its moon is first mentioned when that extraction starts. Off until you bind it to a webhook, and nothing counts as sent until one is bound, so binding it later lists every moon still missing a scan.
- **Plugin Health**, a new group on the webhook form, in Settings, Notifications and on the routing map, for alerts about the plugin itself rather than your moons or taxes: Price Provider Trouble, moved from Moon Events, and Moon Scan Missing. Each has its own switch, so they can go to different channels. Price Provider Trouble also gets a master switch and a role ping under Settings, Notifications, and its Slack switch now saves.
- **Outstanding Mining Tax has its own card under Settings, Notifications**, with a master switch, a role to ping, and a corporation filter. The filter lists only the members of the corporations you pick, by the corporation SeAT or the plugin's lookups place them in, and says so in the message; with one corporation picked, its link opens Tax Overview on that corporation. Pick none and it lists everyone who owes, as before. The switch is on until you turn it off. While it is off the digest is not worked out at all, and the 7 days between digests count from the last one that actually went out, so a spell switched off, or with nowhere to send it, does not push the next one back.
- Fixed: **four switches on a webhook never saved.** Price Provider Trouble, Outstanding Mining Tax, Extraction at Risk and Extraction Lost are on the webhook form, but saving never sent them, so every save switched all four off, ticked or not. They save now. If you ticked any of them, open the webhook and tick them again.
- Fixed: **Metenox Cargo Bay Full went to every webhook.** It had no switch on the webhook form and the plugin never checked for one, so every enabled webhook got it, whatever the webhook was for, unless it was assigned to a corporation other than your Moon Owner Corporation. The routing map meanwhile showed it going nowhere. It now has its own switch under Moon Events and goes only where that is ticked. No webhook has it ticked yet, so from this update it goes nowhere until you open the webhooks that should get it and tick Metenox Cargo Bay Full.
- Fixed: **the master switch and role ping for Moon Chunk Unstable, Extraction at Risk and Extraction Lost never saved.** Settings, Notifications shows both for all three, but saving left them out: the page said it had saved, then showed the switch on again and the role box empty. All three were sent whatever the master switch said, and mentioned nobody, not even a webhook's own role. They save now, and a switch greyed out because Manager Core or Structure Manager is missing keeps its setting when you save. Nothing was kept from before, so if you meant to switch any of them off or give them a role ping, do it again.
- Fixed: **the Slack channel under Settings, Notifications ignored some of its boxes and had none for others.** Unticking Moon Chunk Unstable or Outstanding Mining Tax did nothing. Extraction at Risk and Extraction Lost had no box and always went. New Invoices Announcement and Metenox Cargo Bay Full had no box either, and every save stored them as off, so after the first save they never reached Slack. Every notification has a box now, and each one saves. Saving only changes what you change, so if you have saved the page before and want New Invoices Announcement or Metenox Cargo Bay Full in Slack, tick them.

### Character Lookups

- **No page calls out to ESI for a character any more.** Names and corporations for characters SeAT does not know, such as visiting miners, are looked up in the background by `mining-manager:resolve-characters` and kept by the plugin, and every page reads them from there. A character nobody has looked up yet shows as *Character info in progress*, and the page refreshes itself once the lookup is in, usually within a minute. Before, a page could sit waiting on ESI, and on a bad ESI day show *Character 12345* and *Unknown Corporation*. Built on the resolver from [Nauclerus](https://github.com/Nauclerus) in [#4](https://github.com/MattFalahe/Mining-Manager/pull/4).
- **Every page names characters the same way.** The ledger, taxes, balances, wallet, events, the moon page, exports, reports and notifications now take names from the same place as the dashboard: SeAT's own records first, then the plugin's lookups. A miner SeAT does not know is named everywhere instead of showing as *Unknown* or a number, and a page names everyone on it in one go however many rows it shows. Charts and tables a page loads after itself also say when a name is still being looked up, and refresh the page once it is in. Files, receipts and stored notes say *Character 12345* rather than *in progress*. The event checks on the Diagnostic page no longer fail on a participant SeAT does not know.
- Fixed: **the fallbacks for when ESI is down never worked.** The plugin asked EVEWho and zKillboard for fields those services do not return, so every fallback came back empty. The lookup now reads them correctly. It asks ESI first, up to 1000 characters a request, and only then EVEWho and zKillboard, a few characters a run. Those answers are checked again sooner, so ESI replaces them on its next good run. It stops calling ESI while the error budget it shares with SeAT's own jobs is low, and an id ESI rejects is set aside instead of failing the whole batch every time.
- The character pickers on Calculate Taxes and on the wallet's manual entry list a corporation's members the same way as the dashboard, so members SeAT has no record of are in them too. A guest corporation lists the characters placed in it.

### Dashboard

- Fixed: **the leaderboard's Show Specific Corporations Only setting did nothing.** Settings saved it and the Dashboard tab showed it, but no leaderboard ever read it. Every top miners board now keeps to the corporations you pick, the Corporation Moon Ore board included, counting their members SeAT does not know as well, and if the lookup behind it fails the board shows everyone rather than an error. The setting covers the whole install, so the tab marks it Global and saves it that way whatever corporation context is switched on, and the dashboard picks up a change on its next load. Found and fixed by [Nauclerus](https://github.com/Nauclerus) in [#5](https://github.com/MattFalahe/Mining-Manager/pull/5).
- Fixed: **miners SeAT has never seen counted as your own members.** SeAT only keeps affiliations for characters it knows, so a visiting miner from another corporation had none and the dashboard treated them as a member. The background lookup now finds their corporation and the dashboard reads it, so they count as guests. Characters nobody has placed yet are still counted as members, as before. Found and fixed by [Nauclerus](https://github.com/Nauclerus) in [#4](https://github.com/MattFalahe/Mining-Manager/pull/4).
- **The leaderboard's corporation list is real.** Settings, Dashboard offered the same wrong list as the General tab, under a note naming three corporations that were written into the page itself. It now lists your member corporations, which are the moon owner and those with their own settings, each with how many of its characters mined in the last 12 months. A guest corporation is not offered: the leaderboard ranks members only, so picking one would empty it.
- The Event Tax chart on the Corporation tab counts the same members as the charts beside it, members SeAT has no record of included.

### Mining Analytics

- Fixed: **miners SeAT does not know were left out.** Top miners, the per-character statistics and the export only counted characters SeAT has a record of, and with a corporation picked every number left out its members SeAT had not placed in it. Every miner now counts and is named, and a corporation means the same here as on the dashboard: its members SeAT knows, members only the plugin's lookups know, and anyone whose mining was recorded under it, less anyone known to be in another corporation. A guest corporation, one that is neither the moon owner nor has settings of its own, means the characters placed in it. Numbers for past months can go up as a result. Nothing stored changes, only what the page counts. The export also keeps rows whose solar system SeAT does not know.
- Fixed: **Period Comparison's trend chart.** It ignored the corporation filter, so its lines showed every corporation's mining while the rest of the page showed the one picked. It left out the days nobody mined, so every later value slid onto an earlier day, it plotted raw ISK under an axis and tooltip that say millions, and it drew both periods against the first period's dates. It now follows the filter, gives every day its own point, plots millions, and labels the days Day 1, Day 2 and on, which is how the two periods line up.
- The Systems and Ores tabs of Compare count a corporation's members the same way as the rest of Analytics, so members SeAT has no record of are in them too.

### Paying Tax

- **A banner at the top of the Mining Dashboard when you owe mining tax**, for members and directors alike: what is left to pay, which period it is for, its due date and the countdown, with a Pay now button that opens My Taxes. Yellow while there is still time, the due date included, red once it has passed, and a part-paid bill says how much has already been received. There is no dismiss button: it goes when the bill is paid, as soon as the payment is matched rather than whenever the dashboard's cache next refreshes. Nothing shows when tax tracking is switched off.
- Fixed: **a part-paid bill lost its payment instructions.** My Taxes only looked for unpaid and overdue bills, so the moment any money landed on a bill, sent by the member or taken from their account balance, the page fell back to the current period with "No tax record" and the steps for paying the rest disappeared along with the bill. It now shows every bill with money still owing, oldest first, until it is settled in full.
- **My Taxes asks for what is left, not the whole bill.** The amount in the payment steps and its Copy button are the remaining balance, with a line saying how much has already been received, so a member who paid part of a bill is not told to send the full amount again. The Current Balance card shows the same figure, and the list of open bills shows what is left on each.
- **Every open bill counts down**: days left to pay, then Due today, then how many days late. The due date card turns red on the same rule the reminders and Tax Overview already use for a late bill.
- Fixed: **Tax Overview's cards left part-paid bills out.** Total Owed and Overdue counted unpaid and overdue bills at their full amount, so a member who had paid anything at all showed as owing nothing. Both now count every bill with money still owing, at what is left on it, and a part-paid bill moves to Overdue once it is past its due date, the same rule as the red badge already shown beside it. The corp members and guest miners breakdown works the same way, and its ISK owed figure now includes overdue bills, which the count next to it already did.
- Fixed: **Collected this month missed part payments and counted last year's month too.** It added up fully settled bills by the month they were paid, with no year, so a part payment counted nowhere until the bill was finished, and on an install more than a year old October included last October. It now adds up the payments themselves from the payment ledger, for this month of this year.
- **Left to Pay** column on Tax Overview, the grouped view and My Taxes history, so nobody has to subtract one column from another, with the Copy button next to it handing over that figure. Bill details show it as well.
- Fixed: **Mark as Paid on a part-paid bill suggested the full bill.** The form adds what you enter to whatever has already been paid, so accepting the suggestion recorded an overpayment. It now suggests what is left.
- Fixed: **a payment marked by hand could overwrite a wallet payment landing at the same moment.** Mark as Paid and the status dropdown read the bill without locking it, while the wallet matcher locks it, so both could add their payment to the same starting figure and one of them was lost. Both now lock the bill first. Mark as Paid also refuses an amount of 0, which turned an unpaid bill part-paid with nothing paid.
- Fixed: **Manual Entry on Wallet Verification either stopped a bill being raised or charged the same mining twice.** It saved a pre-paid tax record for the dates typed in, which the real bill for that period never took into account. One starting on the period's first day took the bill's place, so nothing mined later in the period was billed; one starting on any other day was charged again in full on the bill. A payment recorded there now works like an upfront payment: it pays off what the member still owes, oldest bill first, and the rest is held on their balance and taken off their next bill. The dates are gone from the form. Entries made before this update are left as they are.
- Fixed: **deleting a part-paid bill made the member's payments disappear.** Only fully paid bills were protected. A bill with any payment recorded against it can no longer be deleted.
- Fixed: My Taxes' Total Paid card counted settled bills only, so it fell short of the Totals row beneath it by exactly what had been part paid. A payment small enough to round to 0.0% of its bill now reads <0.1% rather than looking like nothing was paid.
- Fixed: **the dashboard and My Mining still counted fully paid bills only.** The Corporation tab's Tax Collected cards and tax chart, the income chart's tax paid line and My Mining's Tax Paid left out every part payment, as Tax Overview's cards did. They now count everything paid on the bills. The income chart reads that from the bills for past months too, rather than the figure kept when the month closed, which only counts bills paid in full. Nothing stored changes, only what the pages show.
- Fixed: **Wallet Verification's cards.** Verified Today counted fully paid bills over the last 30 days, and Total Verified ISK added up those bills alone. They now read Bills Credited and ISK Verified, Last 30 Days, and count every payment credited in that time from the payment ledger, the same source as Tax Overview's Collected card.
- Fixed: **paying on the due date counted as late.** The due date is a day, but it was compared as the midnight it starts with, so a payment made during it showed *(late)* on My Taxes and counted under late payments, and an unpaid bill was treated as late from the first minute of it: the red badge on Tax Overview, the overdue wording in reminders, and theft detection. A bill is now late once its due date is over. With an ESI Wallet Lag Buffer under 24 hours a bill was also marked Overdue during its due date. It now waits for the day to end, whatever the buffer.
- Fixed: **a token payment closed a guest's theft incident.** Theft detection only treated unpaid and overdue bills as unpaid, and a part-paid bill keeps status Partial however late it gets, so a guest could pay a few ISK on a bill and have their incident closed as all taxes paid. It never opened one over a part-paid bill either. A part-paid bill now counts as unpaid for theft detection, starting with bills raised after this update: older ones keep the old rule, so upgrading does not open a batch of incidents over debts nobody was chasing.

### Scheduled Commands

- Fixed: **`verify-payments --reset-month` never matched anything again.** It undid the month, then started a second copy of itself to do the matching, which found the first copy's lock and skipped, so every invoice in the month was left unpaid. It also undid more than matching could put back: payments marked or assigned by hand, balance drawn from credit, and the surplus a payment had banked, which was either lost or banked a second time. And it could release a payment still recorded against another month's invoice, which matching would then credit twice. It now matches again in the same run, and only undoes what the matcher did: a wallet payment whose every slice was matched automatically onto that month's invoices. Everything else is left as it is and listed with the reason, an unspent surplus goes with its payment, and it will not start while automatic matching is switched off.
- Fixed: **with tax reminders switched off, bills only turned overdue on the days bills are calculated.** `calculate-taxes` runs every night, but on any other day it stopped before its overdue check, leaving that to Send Tax Reminders. It now checks first, every night, whether reminders are on or not and whether or not the night's calculation runs.
- Fixed: **`update-extractions` marked every moon chunk expired about three hours after it arrived.** It kept its own copy of the status check, which read the auto-fracture time as the end of the chunk's life, so every run wrote the chunk back as expired while it still had two days of mining left. Everything that skips expired chunks went quiet with it: the Moon Chunk Unstable warning, jackpot matching while the ledger is processed, and the extraction-at-risk alerts. The import now uses the same check as the rest of the plugin, so a chunk still inside its window goes back to ready on the next run. The scheduled run and the Refresh button now share one import, so they cannot drift apart again, and the scheduled one keeps the estimated value up to date as Refresh did, until the chunk fractures and its value is settled. A cancelled extraction also stays cancelled when it is imported again, instead of being set back to extracting, then ready, then expired on the times of a chunk that never came. Found by [Nauclerus](https://github.com/Nauclerus) in [#8](https://github.com/MattFalahe/Mining-Manager/pull/8).
- Fixed: **`update-extractions` logged a false warning for nearly every chunk.** It warned that a ready chunk "did NOT transition from 'extracting'" and that no notification was fired, but the import marks an arrived chunk ready by itself, and the arrival notification is sent by `check-extraction-arrivals` every minute. It now warns only when a chunk arrived more than half an hour ago and its arrival notification still has not gone out.
- Fixed: **`update-ledger-prices` could stop dead on a mining row with no solar system.** Observer mining from a structure SeAT has never resolved is stored without a system, and the corp-moon check behind the only-corp-moon-ore rule would not accept one, so the nightly run died at the first such row and every row after it went unpriced. A row with no system now counts as not confirmed to be your moon, which is what the check already concluded whenever it could not find one, so no tax changes. Found and fixed by [Nauclerus](https://github.com/Nauclerus) in [#6](https://github.com/MattFalahe/Mining-Manager/pull/6).
- **A price refresh can no longer outlive its own lock.** `cache-prices` held a ten minute lock, but a provider that hangs rather than refuses turns one failed batch of a hundred ids into fifteen requests on a thirty second timeout, so a bad run could keep going for the better part of an hour. The lock expired underneath it, and anything started by hand in that window began a second refresh on top, doubling the traffic at exactly the moment the provider was already struggling, which is how a Janice key gets blocked. Both `cache-prices` and `update-ledger-prices` now work to a time budget, stop starting new work when it runs out, say how much was left undone, and take a lock sized to that budget instead of a number chosen separately. Stopping early costs nothing: prices it did not reach keep what they had, and ledger rows it did not reach stay exactly as they were.
- Fixed: **`update-ledger-prices` stopped part way through and reported success.** It paged the ledger with offsets while the loop wrote to `total_value`, which is one of the columns the query selects on, so priced rows dropped out of the result set and the paging walked straight past the ones that shuffled back. `--all-unpriced` was the worst of it: the run could finish after a single batch of 500 with thousands still unpriced. It pages by id now, so every row that matches is visited once.

### Moon Analytics

- Fixed: **an extraction's utilization only counted mining on the day its chunk arrived.** The mining window ended at the auto-fracture time, a few hours after arrival, so the days the belt was actually mined never made it into the figure. It now runs from arrival to the end of the chunk's life: fracture, the mining window (48 hours, longer with a rig) and the 2 hour unstable tail. Found by [Nauclerus](https://github.com/Nauclerus) in [#8](https://github.com/MattFalahe/Mining-Manager/pull/8).
- Fixed: **the monthly cards and the Moon Utilization table stopped counting at the month's last auto-fracture.** Mining done on a chunk after it fractured, often the last days of the month, never reached the month's mined figures. They now run to the end of the last chunk's life.
- Fixed: **a moon pulled more than once in a month had its mining counted once per chunk** in the Moon Utilization table, so a moon pulled twice showed twice what was mined there, and its utilization with it. Each refinery's mining now counts once.
- **The per-extraction view's dates run from arrival to the end of mining** instead of to the auto-fracture, which fell on the arrival day. The extraction picker shows the same range.
- Moon Analytics is worked out when the page loads, so earlier months show the corrected figures as well. Nothing stored changes.

### Mining Ledger

- Fixed: **the ledger could count the same mining twice, and wore away mining from other moons.** Character ESI reports everything a pilot mined of one ore in one system that day; the corporation observer reports what came off your own refinery, so where the two overlap the plugin takes one from the other. It did that in three places, each with its own rules: when an observer entry first came in, again after each `process-ledger` run that found observer mining, over the last 30 days and against any corporation's observer, and again in the nightly summary run over the last two days. The repeats could not tell a row had already been reduced, so a pilot's mining from somebody else's moon was taken off again on later runs until nothing was left. And the same mining could still end up in the ledger twice, once as a taxed observer row and once as an untaxed personal copy.

  Now a personal row is reduced once, when it first meets an observer row, and the nightly summary run removes a personal row from the last four days whose quantity is **exactly** what your own observer already accounted for. That is the one case that can be proved, so a pilot who also mined somebody else's rock keeps their remainder. Only your Moon Owner Corporation's observers count as yours, days covered by an issued invoice are left exactly as they are whatever they hold, and every day it changes has its daily summary rebuilt so the ledger and the summaries cannot drift apart. New command `mining-manager:reconcile-personal-mining` does the same on demand, with `--days` to reach further back and `--dry-run` to report what would go without writing anything. Running it twice is safe: the second pass has nothing left to match. Rows already taken off are not put back.

  No tax changes: a personal moon-ore row was never taxable, so this corrects the value figures on dashboards, leaderboards and member totals, not anybody's bill.

- Fixed: **My Mining showed tax for untaxed mining.** When neither the daily summaries nor the ledger had any tax for the period, as for exempt mining or a 0% rate, it worked out an estimate at the regular ore rate. It now shows what was worked out, and nothing when nothing is due.
- Fixed: **My Mining's Tax Paid ignored the character picked**, while Tax Owed followed it, so the outstanding figure set one character's bills against the whole account's payments. Both now cover the same bills.
- Fixed: **Corp Rank ranked against the whole install.** It compared the account's total with every single character on it, guests and other corporations included. It now ranks among your corporation's miners, account against account.
- Fixed: **from the 29th to the 31st, My Mining's six month chart showed one month twice and skipped another**, and on some of those days the oldest month lost its mining. It counts back from the 1st now.
- The Estimated Tax and Sessions tiles on My Mining no longer say This Month: they cover the period picked above them, like the rest of the page.

### Ore Classification

- **Zuthrine is no longer imported.** EVE publishes it with full flavour text, a Mercoxit-family rock full of Morphite needing deep core mining, but it carries no market group so it cannot be sold and no reprocessing output so it cannot be refined. There is no route to a value for it and there never will be, which makes it objective ore that something asks you to mine and hand in. It joins event ore and Mutanite in being skipped at import, so it is never taxed, valued, charted or counted towards an event. Rows already in your ledger stay exactly as they are.

### Schema

- `000031` adds `mining_manager_moon_rotations` and `mining_manager_moon_rotation_slots` for blueprints, and three nullable columns on `moon_extraction_plans` recording which blueprint, slot and cycle wrote a pull.
- `000032` stamps the part-payment cutover for theft detection. It writes one settings row and changes nothing else.
- `000033` adds the webhook opt-ins for Refinery Gone, Moon Extraction Cancelled, Moon Not Rescheduled and Moons Need Planning, all off by default, and `mining_manager_refinery_alerts`, where the planner keeps what it knows about a refinery between runs.
- `000034` adds a nullable `moon_rigs` column to `moon_extractions` and `moon_extraction_history`: the moon rigs each extraction was pulled with. Existing rows stay empty.
- `000035` adds `mining_manager_character_affiliations`, where the plugin keeps the names and corporations it looked up for characters SeAT does not know.
- `000036` adds the webhook opt-in for Moon Scan Missing, off by default, and `mining_manager_moon_scan_alerts`, which remembers what has already been said about each moon with no scan.
- `000037` adds `is_final`, `final_marked_by` and `final_marked_at` to `moon_extraction_plans`: a refinery's last planned pull, and who marked it when. Every existing pull stays an ordinary one.

No existing column is altered or dropped, and none of these migrations touches a row that already exists.

## [2.0.4] — 2026-09-23 — The Ecosystem Era: Payments and Balances

Wallet payments, rebuilt. A member who sends tax ISK without pasting the tax code used to leave a transfer that nothing could match and no button could resolve. It can now be assigned to the invoice it was meant for, whatever a payment does not settle rolls onto the next unpaid invoice, and anything left over is held as account balance that members can see and directors can give back. Around that: the personal mining import counts the whole day, the ore registry catches up with everything CCP has shipped, the Extraction Simulator gains a moon search, and price refreshes stop asking for one ore at a time.

> Mental model: a wallet transfer is money looking for an invoice. Matching it by tax code is the fast path; assigning it by hand is the fallback. Either way the transfer is claimed exactly once, and every invoice it touches records its share. An invoice that has gone out is a record, not a calculation.

**Backwards compatible.** Nine new migrations, none of which alters or drops a column, and no new ESI scopes. Invoices already issued keep their totals, and mining already in the ledger keeps the categories and rates it was billed on. Upfront payments stay off until you switch them on, and the outstanding digest sends nothing until it is bound to a webhook. Cascading a remainder and holding surplus as balance are on by default, for payments from the update on, and both are switches under Settings, General.

### Wallet Verification

- **Assign to invoice** on every pending payment: shows who paid and how much, lists that player's open invoices (alts included when Treat a player's characters as one account is on), and credits the payment where you point it.
- **Remainder cascades** onto the next oldest unpaid invoice and keeps going until the money runs out. **Surplus is held as account balance** and comes off their next invoice. Both are switches under Settings, General, Payment Settings.
- **Hold as account balance** is offered for a codeless payment from somebody who owes nothing, and picked automatically when they have nothing outstanding.
- **Undo** reopens the invoices and returns the transfer to the queue. Refused once part of the surplus has been spent elsewhere.
- Status badges say why a payment is waiting: no tax code, unknown code, not yet applied, or before the cutover. The **Mismatched** tile now means a code matching no invoice, instead of repeating the pending count.
- Payments from before the cutover that carry a valid code are hidden, since the old pipeline recorded only the most recent payment per invoice and cannot prove the earlier ones were credited. Codeless ones stay visible, because nothing could ever have matched those automatically. **Show them anyway** reveals the rest.
- Fixed: **Sync, Auto-Match, Verify and Dismiss all did nothing.** `toastr` was never loaded on any page in the plugin, so the first line of each handler threw. Verify also re-ran the same code matcher that had already rejected those rows, and read `character_wallet_journals` where the page reads the corporation journal. Sync called a method that does not exist and answered 500. A batch where every row failed still returned 200 with a green toast.
- Fixed: a partial payment could be credited twice, because the guard read a single `transaction_id` column that every new payment overwrote.
- Fixed: a tax code typed into the transfer's **reason** was invisible to two of the three matchers, which read only `description`.
- Removed a wallet journal listener bound to a SeAT event that does not exist, and which read the wrong side of a donation.
- Mark as Paid, bulk Mark as Paid and the status dropdown now record a payment row, so hand-settled invoices reconcile like any other. Bulk Mark as Paid also marks tax codes used.

### Balances (new tab)

- Directors see everyone holding a balance, the corporation total and how much has been applied; members see their own, alt-aware. Every balance lists what it was spent on. The tab hides itself until somebody holds a balance or upfront payments are on.
- **Upfront payments** (Settings, Features, off by default): a standing keyword in the transfer reason, `MM-UPFRONT` by default, lets a member pay before being invoiced. It settles what they owe oldest first and holds the rest. A tax code still wins if both appear. The keyword and its switch are global, and cannot overlap the tax code prefix.
- **Refund** returns a held balance, full or partial, with a required reason. Nothing sends ISK: EVE has no API for it, so a director makes the transfer in game with `MM-REFUND` in the reason and the plugin watches the corporation wallet for it, across every division. Until it arrives the refund reads **Awaiting transfer**.
- **Mark as sent** closes a refund that will never match, with a note, and reads **Sent (by hand)** rather than **Sent**. **Undo** is offered for those, but not for a refund matched to a real transfer.
- A refund can go to any character on that player's account, reading the same accept-alts setting tax and upfront payments use. Two transfers that both fit leave the refund pending rather than guessing.
- Switching upfront payments off leaves held balances alone: they stay spendable, because the money is the member's. Holding surplus as credit is a separate switch, and a director can still bank a payment by hand, with a warning that doing so overrides a setting.

### My Taxes

- **Account Balance** panel, shown only when there is a balance, alt-aware so a surplus sitting on a mining alt is visible against the account it belongs to.
- An invoice settled from balance says so, on the page and in its notes, so it reaches the exports and the receipt.
- Fixed: the payment steps told members to pay from their own wallet, which cannot send ISK to a corporation. They now say to right-click the corporation in game and choose **Give Money**.
- Fixed: Tax History put the first half of a fortnightly month above the second, because both halves carry the same month value. Ordering is now on the period's own start date, here, on the overview and in every export that lists tax records.

### Tax pages

- **Tax Overview** opens on what needs chasing: overdue, unpaid, partly paid, settled, newest period first. Every money and date column sorts as a number rather than as text, which is why the page used to look shuffled. New **Outstanding (not fully paid)** filter, which is where the digest links to.
- **Tax Codes**: admins can **Mark used** on a code whose invoice is settled, and **Delete** one that should not exist at all. Periods sort properly here too.
- **Calculate Taxes** opens grouped by account, with the flat list one click away. **Regenerate Codes** is gone: it ran what Recalculate runs, and an issued invoice never gets a new code. Every button explains itself on hover.
- **Invoice detail** gains a **Payments received** table listing every payment credited to it, with amount, date and origin. `transaction_id` only ever held the most recent one, so instalments were invisible.
- Fixed: **a partly paid invoice was never chased.** Reminders and the invoice generator selected only unpaid and overdue, so it was never invoiced for the remainder, never reminded about, and could never become overdue however late it got. Where an amount was quoted it ignored what had been paid. Fixed in all four places that ask somebody for money.
- Payment codes are now minted when the tax record is created, so a part-paid invoice still carries the code a member needs to pay the rest.
- Reminders and overdue notices name how much of the period was already met from balance, on Discord, Slack and EVE mail.
- New **Outstanding Mining Tax** digest: a weekly list for directors of who still owes, largest first, following the invoice chain rather than a fixed weekday. Per-webhook opt-in, corp-scoped so it never reaches the members it names.
- Fixed: `calculate-taxes --recalculate` could rewrite an invoice that had already gone out. Both recalculation paths now leave an invoice alone once it has a payment code, money against it, or a paid or partial status, and log the recalculated figure instead of storing it.

### Mining ledger and ore classification

- **Personal mining is counted in full.** SeAT adds a row each time a fetch finds the day has grown, and the import was taking each row as the whole day. On an install that taxes belt, ice or gas, bills from this update on will be higher. The import still reads the last two days by mining date, so invoiced days do not move, and nothing already in the ledger is recounted.
- `mining-manager:import-character-mining --dry-run` walks the same path and prints the same table without writing anything, including which dates new entries would carry.
- **Event ore, quest ore and Mutanite are left out entirely**: Tyranite, Nephrite, Dense Moissanite, Amethystic Crystallite, Hiemal Tricarboxyl Condensate, Volatile Ice, Veldspar Isotope, and all six Mutanite types from Homefront Operations. Not imported, taxed, valued or charted. Rows already in the ledger stay as they are. Reported in [#3](https://github.com/MattFalahe/Mining-Manager/issues/3).
- **The registry catches up with CCP**: 401 type ids to 540. IV-Grade for all fifteen classic ores, the Exordium 0-Grade tier, four X-Grade families, Prismaticite, nine gas colours plus 27 compressed gas types and Fullerite-C32, base and compressed Rakovene and Bezdnacine, and 63 batch-compressed variants recognised but deliberately unpriced. Neo-Jadarite is priced too, the material Nesosilicate Rakovene reprocesses into, so that ore's refined value is no longer short by the whole of it. Comments updated for CCP's rename of every ore variant to the numeric scheme.
- **New categories apply from this version forward.** A cutover is stamped, so mining already in the ledger keeps the rate and categories it was billed on whatever recalculates it later. `update-ledger-prices` and `backfill-ore-types` both stop at it, and `backfill-ore-types` gains `--scope`, `--dry-run` and a report of every category movement.
- **Mining that arrives after the bill is marked, not quietly charged.** A late row keeps its quantity and value, carries a zero rate and holds a note saying why, shown on the entry detail page. Where observer data is catching up on a row already billed, only the extra is added, and the billed value and tax stay exactly as they were. The ISK on genuinely late mining is not recovered.
- Fixed: **cross-source dedup could rewrite billed mining.** The import-time dedup and two orphan sweeps took no interest in whether an invoice covered a row. All three now leave covered rows alone and log each one they skip.
- Fixed: the nightly `update-ledger-prices` **never asked which ore you actually tax**, so the entry detail page could show a tax figure for mining that is not taxed and appears on no bill. Invoices were never affected, since they are built from the daily summaries.
- One `OreClassifier` replaces the same decision copied into six places, two of which had already drifted. No ore that can be mined changes category.
- The **reprocessing calculator** lists ore names it could not recognise above the results instead of dropping them silently, which usually means your static data is behind CCP's names.
- Fixed: the Diagnostics test data generator paired most of its type ids with the wrong ores, including two that do not exist in EVE.

### Extraction Simulator

- **Find Moons**, a search across every scanned moon, above the simulator. Filter by region, constellation and system (pickable in any order, and picking a system fills in the other two), security band, class, moon ore share, ores a moon must contain, composition rules such as R16 at least 20%, value over a chosen number of days, and quality. Click any column heading to sort by it, again to turn it around. **Simulate** opens a moon below, **Export CSV** downloads every match, and simulating a moon also lists up to three better scanned moons of its class nearby.
- Listing every valuable moon in a region at once is far stronger intel than looking them up one at a time, so Find Moons needs Director, Moon Manager or the new **Moon Finder** permission. Members keep the simulator itself.
- **Moon name** finds a single moon from any part of its name, such as `9OLQ-6 V - Moon 15`.
- **Quality is rated within a class.** It was a fixed ISK amount per 28 days, so an R4 moon could barely rate above Poor and a rating moved whenever prices did. A moon is now ranked against every scanned moon of its own class: Exceptional is the top 10%, Excellent the top 25%, Good the top half, Average the top 75%, Poor the rest. A class needs five scanned moons before anything in it is rated.
- **Refined value leads**, here and in Find Moons. Raw moon ore barely trades, so one thin sell order can put a silly price on a moon, while what the ore reprocesses into is steady. Both figures are always shown and both are named. Settings, Pricing decides which one leads, and Find Moons can switch per search with **Value by**.
- **Prices come from the cache** the scheduled refresh keeps, instead of a live request per ore every time somebody presses Simulate.
- **The simulator says when the figure on screen is not the one tax uses.** Which value leads and which one tax is worked out from are separate settings, so they can disagree, and when they do the simulation and Find Moons say so, with a button to switch. A missing price is named only where it changes the figure shown: a raw ore with no market counts as 0 in the ore value, which is normal, since raw ore mostly trades compressed or refined, and a refined material with no price leaves the refined value short.
- **Mark the moons somebody else holds.** ESI only reports our own structures, so a search over a region cannot tell which moons are taken. A result can be marked with the corporation or alliance holding it and a note, and carries a **Claimed** badge naming who reported it and when. **Moon is free** closes the report rather than deleting it, so a moon that changes hands keeps its history, and a claim clears itself once one of your own refineries drills that moon.
- **Watchlist.** Star a moon worth coming back to, with a note saying why, so the next person searching picks up where you left off. A watched moon drops off the list by itself once a refinery of yours drills it.
- Fixed: **moon ore share read as 100% on nearly every moon.** It summed every ore in the scan, regular asteroid ore included, so it said how complete the scan was rather than how much of the chunk is moon ore, and the **moon ore at least** filter had nothing left to exclude. Both the column and the filter now count the R4 to R64 ores only, so a moon that is half Veldspar reads 50%. The same figure under the simulator was wrong the same way.
- Moons one of your refineries still sits on are marked **Ours** automatically. Each of the three marks can be filtered on or hidden, and the CSV carries them.

### Moon Planner

- A scheduling mismatch now offers **Realign** (move the plan to the time the drill was really set for in game) and **Ignore** (keep the plan's time and record that the pull went ahead off-plan) instead of Dismiss. Both need a reason, both are saved to the change history with who did it, and neither moves later plans for that refinery.
- A cancelled extraction no longer raises a mismatch on the page, which matches the alert: that already left cancelled extractions out.
- Fixed: **placing a pull by hand has never worked, on any refinery.** The planner read a `moon_id` column off `corporation_structures` that SeAT does not have. That failed outright on save, and returned null quietly everywhere else, so auto-filled plans were stored with no moon and the calendar read **Unknown Moon**. The moon is now resolved from live extractions, then archived history, then SeAT's own extraction table. Saving also checks the structure is a refinery this corporation owns.
- Fixed: the schedule-mismatch alert could never finish, because writing the already-warned latch through the model tried to save display-only attributes as columns.

### Analytics

- Every page **opens on your own corporation** instead of All Corporations, which on a shared SeAT quietly showed a director other people's mining. All Corporations stays in the dropdown as a deliberate second choice.
- **Performance Charts** can be filtered by source (all mining, my moons only, all moon ore, other moons only), by ore category, and by player (picked by main, counted across every character that player mines on). Exports carry the same slice. The page says that "other moons" is inferred rather than recorded, and says when a filter is reading ore classification, since older rows carry the categories they were billed on. A filter that finds nothing says so instead of drawing five empty charts.
- Fixed: the **Moon Analytics month picker** never worked. Two inputs named `month` were submitted on every request, and the hidden one still held the month the page had been rendered with.
- **Moon managers can open Moon Analytics.** The rest of Analytics stays with directors. The Moon Planner link in the sidebar also shows for directors now, who already had access to the page.

### Notifications

- New **Price Provider Trouble**: says so once when price refreshes stop getting through and once when they work again. It goes by types that already have a price, so ore with no market is never mistaken for a provider that is down. Per-webhook opt-in, off by default.
- **Extraction Started** names the pilot who lit the drill and their main. With Manager Core that name is always there; without it the alert waits for the in-game notification to reach SeAT, and goes out without the name if six hours pass, so a missing notification can delay the alert but never lose it.
- Fixed: **"Fractured by" was always blank** on the moon pages. The plugin looked for that pilot in a format the in-game notification does not use. Chunks already recorded as fractured keep what they had.
- Fixed: **Extraction Started, Next Extraction Planned and Moon Scheduled Off-Plan posted to Discord with no detail at all**, because the Discord field builder never learned about them. "Next Extraction Planned" said the next pull was "planned below" with nothing below it. Slack and EVE mail were always fine.
- Fixed: **editing a webhook switched four alerts off.** The outstanding tax digest, Price Provider Trouble and the two cross-plugin extraction alerts were on the form but never filled in when a webhook was opened, so saving it for any other reason turned them off. Check your webhooks after upgrading, because anything switched off this way stays off. The icons in the webhook list left those out too, along with Extraction Started and the two planner alerts.
- Discord timestamps pick up an EVE time label, added only where the sender has not added one already.

### Pricing

- **Janice is asked once per hundred prices, not once per price.** A refresh made several hundred requests every four hours, each with up to six quick retries when one was refused. Janice publishes no rate limit, but its owner blocks keys for excessive traffic. Fuzzwork gained the same treatment; SeAT and Manager Core already read what they need in one go.
- A request that fails with a server error, a timeout or a rejection is retried in halves. A refusal (401, 403 or 429) stops the refresh instead of asking again in smaller pieces, which is exactly the traffic that gets a key blocked.
- **A failed lookup no longer wipes a good price.** A price that could not be fetched was written as zero with a fresh timestamp, which threw away the last good price and made the miss look like a current price of nothing. A price is written only when there is one, each side of the market on its own, and a type nothing came back for keeps what it had, stale timestamp included, so the next run still counts it as due.
- Fixed: **Janice with the split method priced everything at zero.** It read `effectivePrices`, which Janice's pricer never sends, so every split price came back as nothing. Split now uses Janice's own midpoint when both sides of the market have orders, and whichever side has them when only one does, rather than Janice's own figure, which halves the price when one side is empty. If you use split, prices are real from the first refresh after updating; invoices already issued keep what they were billed.
- Fixed: **scheduled refreshes skipped every other run.** A four-hour schedule against a four-hour cache duration met the previous run's prices a few seconds short of expiry and skipped them, so prices really refreshed every eight hours and read as stale for half of that. A run now refreshes anything older than half the cache duration. `--force` still refreshes everything.

### Settings

- **Allow Data Export** had never worked: every view reading it fell back to its own default and left the button on. It now means what it says, and **off is off for everyone**, directors and admins included, across mining, tax, analytics, theft, reports and the simulator's exports. The check is on the endpoints rather than the buttons, so an old export link answers with an explanation instead of a file. Your settings backup is deliberately outside this.
- **Settings export** now carries each row's corporation instead of collapsing a multi-corporation install into one context. Webhooks can travel too, but only when asked for, since a webhook URL is a credential. Files from the old export still import, treated as global, and say so.
- **One colour for each moon class**, everywhere. R4 to R64 were coloured three different ways, so the same moon could read gold on one page and grey on the next. Every page now uses the colours SeAT itself uses, set by the plugin rather than left to your theme.
- The sidebar icon is now the gem, matching the plugin map in Manager Core.
- Fixed: three buttons rendered their own translation key instead of a word.

### Diagnostics

- **Master Test** gains checks for the upfront payment setup, refunds still waiting on a transfer after a week, the personal import falling behind inside its two-day window, moon notifications not reaching SeAT, Extraction Started alerts stuck past their wait, the ore classification cutover, ignored ore reaching the ledger, and **Unrecognised ore types**, which lists any mined type the registry does not know.
- **Payment reconciliation** moves into the Master Test as well, so the one-click run says whether every paid or partly paid invoice raised since the cutover matches the payments recorded against it. An invoice raised before the cutover is left out even when it was paid after, because whatever the old pipeline credited it with has no breakdown to match. The Tax Trace tab keeps the full version, which also names transaction claims that produced no allocation.
- New Master Test check: **invoices carry their payment code**. Codes used to be minted only for invoices in certain states, so a part paid one could go out with no reference for the member to quote.
- New Master Test check: **Moon value shown matches the value taxed**. It warns when the simulator and Find Moons open on refined value while tax is worked out from ore value, or the other way round.
- The tax pipeline check gains **Step 4b: Payment Reconciliation**, checking the same invoices in full.
- **Data Integrity** flags account balances that cannot be right, refunds whose balance row is gone, and mined ore valued short for want of a price. Which price counts follows how you value ore: by refined value, the default, a refined material with no price; by ore price, a raw ore with none. A raw ore with no market price is expected and is not raised when you value by refined value, since raw ore is mostly traded compressed or refined.
- **Settings Health** lists the feature switches, and **Health Checks** counts payment allocations, held balances, pending refunds and planned pulls.
- Fixed: **Data Integrity counted resolved duplicates as duplicates.** Two rows for one character, day, ore and system are normal, because the character and observer endpoints both report the same mining and dedup keeps the personal row for the remainder. The rows dedup did resolve are soft deleted and were being counted as well. It now groups by source and ignores deleted rows.
- Fixed: **Tax Trace warned about every ore on an install that taxes one category.** "Taxable ore with 0% effective rate" and "has value but zero tax" fired on ore that is simply not taxed here, and on mining deliberately left untaxed because its period was already invoiced. One warning replaces them, and only when the category is switched on, carries a rate, and still came out at zero.
- Fixed: **the price cache looked unhealthy when it was not.** The Health Checks card, the price cache tab and `diagnose-prices` counted every type with no market as a failed lookup and every type keeping its last good price as stale, and `diagnose-prices` blamed the API key. Neither is a fault, and with prices now kept when a lookup comes back empty, the Health Checks card would have warned on every install. All three now go by the provider status the refreshes record: they warn only when the provider is failing or no price has been written for longer than the refresh allows, and show the rest as plain counts. Raw ore is no longer on the price cache tab's essential list.
- Fixed: `diagnose-prices --show-coverage` reported impossible percentages, such as Gas at 16 of 12, from hardcoded counts that had drifted from the registry.

### Commands

- `backfill-ore-types`, `backfill-event-records`, `backfill-extraction-history`, `backfill-extraction-notifications`, `restore-data` and `initialize` now hold a lock, released in a `finally`.
- `verify-payments --reset-month` shows what is at stake before it does anything: how many invoices, how much ISK, which allocation rows and payment codes. Then it asks. `--dry-run` stops there, `--force` skips the prompt, and a non-interactive run cancels rather than proceeding on a default.
- `update-ledger-prices --all-unpriced` reports how much it is about to touch and asks first.
- `generate-test-data --cleanup` now asks before it deletes. The prompt on that command covers generating rows and the cleanup ran before it, so the deletes happened before anyone had been asked anything. It now counts the test corporations and characters it is about to remove, says plainly that it reaches `character_infos` and `corporation_infos`, which belong to SeAT rather than to this plugin, and defaults to no, so a run with no terminal attached cancels instead of deleting.
- Fixed: `restore-data` could leave foreign key checks switched off if it threw on the way to re-enabling them.
- Fixed: Help offered a `--dry-run` for `detect-theft` that has never existed. It now points at the Theft Detection tab on the Diagnostics page for a look that records nothing.

### Permissions

- New `mining-manager.moon_finder`: Find Moons on its own, without the planner or analytics.
- `mining-manager.moon_manager` now also opens Moon Analytics and Find Moons.

### Schema

- New tables `mining_manager_payment_allocations` and `mining_manager_payment_credits` (`000022`).
- `000022` also backfills `mining_manager_processed_transactions` from the transaction ids already recorded on invoices and tax codes, so the new guard recognises what the old pipeline credited, and stamps the payment cutover.
- `000023` fills in the moon behind each existing extraction plan, so plans made before the planner could resolve one stop showing an unknown moon.
- `000024` adds the webhook column for the outstanding digest.
- `000025` stamps the ore classification cutover.
- `000026` adds `mining_manager_payment_refunds`.
- `000027` adds who confirmed a refund by hand and why.
- `000028` adds `mining_manager_moon_claims`, the moons somebody else already holds.
- `000029` adds `mining_manager_moon_watchlist`, the moons to come back to.
- `000030` adds the webhook column for the price provider alert.

No existing column is altered or dropped. Two of the migrations write to rows that already exist, and neither changes an amount, a status or anything a member was billed: `000022` records the transactions older invoices were already credited with, so they can never be credited a second time, and `000023` fills in a moon only on plans and history rows that have none.


## [2.0.3] — 2026-07-24 — The Ecosystem Era: The Moon Planner

The Moon Extraction Planner: a corp-internal calendar for staggering refinery pulls so chunks don't clump faster than a small crew can mine them. SeAT can only read the extractions a director fires in-game, so the planner is a coordination tool — it never controls the structure. Additive: one new permission, two new tables, a handful of columns, three opt-in notifications. No new ESI scopes.

### Moon Extraction Planner

- New **Moon Planner** page under Moon Manager, gated by the standalone `mining-manager.moon_manager` permission (directors and admins included).
- Shows three months at once, all in **EVE time (UTC)** — the clock the in-game structure scheduler uses. The add/edit form takes EVE time and confirms what that is in your local zone.
- **Auto-fill from history** projects each refinery's pulls from its arrival cadence (needs 2+ past arrivals) and spreads them to honour a configurable minimum gap (default 24h, set in Settings → Notifications). Refineries with too little history of their own use the corp-median cadence.
- **Re-anchor** a recurring day by moving a pull — future projections follow the new day.
- **Minimum-gap guard**: placing a pull within the gap window of another arrival asks for confirmation, enforced client- and server-side.
- Live and completed extractions are **locked** — they're set in-game, so the planner records them and can't edit them. Archived pulls stay visible.
- Per-refinery panel with cadence, next projected pull, a coverage badge (`Planned N×` / amber `Not planned` for a skipped moon) and a highest-ore-tier badge (R4–R64). Uncovered refineries sort to the top.
- **Change history**: who created, moved or removed each planned pull.

### Notifications

- **Extraction Started** — a refinery lit its drill. With Manager Core installed it's detected in about 2 minutes via ESI fast-poll instead of the ~30-minute moon-extraction endpoint cache. Toggle at Settings → Notifications → Extraction Started — Detection Speed.
- **Next Extraction Planned** — after a chunk is ready, announces the refinery's next planned pull.
- **Moon Scheduled Off-Plan** — a moon's in-game extraction is set more than 30 minutes off the plan; flagged on the calendar and pinged once.

All three are per-webhook opt-in and off by default.

### Schema

- New tables `moon_extraction_plans` (`000019`) and `moon_extraction_plan_audits` (`000020`).
- Additive columns on `moon_extractions` and `webhook_configurations` (`000019`, `000021`). All defaulted, no backfill.

## [2.0.2] — 2026-05-31 — The Ecosystem Era: Field Repairs

Bug fixes for issues that surfaced in production after v2.0.1: the moon-chunk-unstable warning silently never firing, the notification dispatcher skipping without saying why, the Mark-as-Paid modal freezing on click, and tax payments from alt characters being rejected. All additive, no schema changes, no new ESI scopes.

### 🐛 Critical bug fixes

**Moon-chunk-unstable notification silently never fired in production.** Root cause: `MoonExtractionService::determineStatus()` treated ESI's `natural_decay_time` field (the auto-fracture mark, ~3h after chunk arrival) as the chunk's expiry point. Every chunk got stamped `status='expired'` ~3 hours after arrival even though it had **50 more hours of mineable life** ahead of it. `CheckExtractionArrivalsCommand` Pass 2 filters `whereNotIn('status', ['cancelled', 'expired'])`, so the wrongly-stamped row was invisible to the cron and the capital-safety warning never fired.

Fix mirrors `MoonExtraction::scopeExpiredByTime()` math — the model has had the correct lifecycle logic all along, it was just `determineStatus()` that drifted apart. Prefers `fractured_at + 50h`, falls back to `natural_decay_time + 50h` as a conservative auto-fracture estimate when `fractured_at` isn't yet populated. Either way the +50h offset matches the actual chunk lifecycle (48h ready + 2h unstable). The UI's "Ready since" / "Unstable in 2h" pills were always correct because they used the runtime helpers (`getUnstableStartTime()`, `getExpiryTime()`); only the persisted `status` column was wrong, and only the cron read `status` directly.

Signature change: `determineStatus(array $data, ?MoonExtraction $existing = null)`. Update path passes `$existing` so the method can read `fractured_at` off the model. Create path (no existing row, so no fractured_at to read) calls without `$existing` and falls through to the `natural_decay_time` fallback — same as before for new rows.

**Recovery for installs already affected** (one-shot, run after deploy):

```sql
UPDATE moon_extractions SET status = 'ready'
WHERE status = 'expired' AND fractured_at IS NOT NULL
  AND DATE_ADD(fractured_at, INTERVAL 50 HOUR) > NOW();
```

After deploy, wrongly-stamped rows also self-heal on the next ESI import (~hourly) — the SQL just shortcuts the wait. Without it, you might miss the 2h unstable warning window for any chunk currently inside it.

**Notification dispatcher silently skipped with no reason.** `NotificationService::send()` had a silent `['skipped' => true]` early-return (no `reason` key) when the `isEnabled()` channel gate failed. The Diagnostic Notification Testing tab showed `reason: unknown`; operators couldn't tell whether the dispatcher had succeeded silently or failed silently. The combination of this + the lifecycle bug meant the moon_chunk_unstable warning could be silently broken at both the trigger layer AND the delivery layer with zero observable signal in any log line.

Fix: dispatcher now calls a new `describeChannelGateFailure()` helper that re-reads each channel signal (EVE Mail / Slack / webhook count) and constructs a specific human-readable reason — *"No enabled channel found: EVE Mail off, Slack off, 0 webhook(s) enabled. Tick at least one webhook in Settings → Webhooks, or enable EVE Mail / Slack in Settings → Notifications."* The reason is in both the API response (so the Diagnostic page shows it) and a WARNING line in `laravel.log`.

Companion fix: `hasAnyEnabledWebhook()` previously caught Eloquent exceptions silently and returned `false`, making every notification skip with no breadcrumb if any model/query issue ever surfaced. The catch block now logs the actual exception at WARNING level so the underlying cause appears in `laravel.log` instead of being swallowed.

**Mark-as-Paid modal froze on click.** Classic Bootstrap 4 modal interaction with AdminLTE: SeAT's `.content-wrapper` creates a local CSS stacking context (transform/filter/perspective on an ancestor). Bootstrap inserts `.modal-backdrop` at `<body>` level (z-index 1040), but the modal-dialog stays inside the wrapper and its z-index gets pinned to the local context. The backdrop ends up effectively above the modal-dialog in the stacking order; clicks land on the backdrop and the form looks frozen. The dialog still renders visually because the backdrop is translucent — so the bug was easy to misdiagnose as a JS handler issue.

Fix: reparent the modal element to `<body>` before show, escaping the wrapper's stacking context. Four direct `.modal('show')` call sites patched with `.appendTo('body').modal('show')`; one declarative `data-toggle="modal"` trigger got a delegated `show.bs.modal` event handler that does the same reparenting (no JS call site to patch).

Five surfaces total: `#markPaidModal` × 2 (taxes index + details), `#eventModal` (events calendar), `#extractionModal` (moon calendar), `#entryDetailsModal` (ledger index). Same latent bug would have hit all five but was less noticeable on the others until you tried to fill a form.

**Tax payments from alt characters silently rejected.** `WalletTransferService::processTransaction()` required the paying character (`transaction.first_party_id`) to be **exactly** the taxed character (`mining_tax.character_id`). Players routinely send tax ISK from their wallet-richest alt rather than the alt that did the mining — those payments dropped on the floor as 'unmatched' even though the tax code in the transaction description was correct.

Fix: the auto-match now accepts a payment if the tax code matches AND the paying character shares a SeAT `user_id` (via `refresh_tokens`) with the taxed character — i.e. is a recognised alt of the same player. New helpers `getCharacterIdsForUserOf()` + `sharesSeatUser()` encapsulate the lookup. Two call sites updated: `processTransaction()` (the listener-triggered auto-match path) and `manualMatch()` (the transaction-to-tax pairing entry point used by the tinker recovery recipe).

New setting `payment.accept_alt_characters` (default `true`) governs the behaviour. UI toggle exposed in **Settings → General** as a switch directly below "Auto-match wallet payments". Default value means the alt-aware behaviour is on automatically; operators who want strict pre-v2.0.2 matching opt in explicitly.

Audit log fires INFO when a payment is credited through an alt (paying char ≠ taxed char). `laravel.log` carries the tax_code, both character IDs, the transaction_id, and the amount. Same-character payments stay quiet. Directors disputing "who actually paid?" can grep the log for `"Payment credited via alt character"`.

**Parallel-implementation gap closed.** `VerifyWalletPaymentsCommand` (the artisan `mining-manager:verify-payments` command) had its own copy of the tax-code lookup loop rather than delegating to the service. The alt-aware fix in the service didn't reach the artisan command, so `--auto-match` kept using strict matching until a follow-up commit applied the same alt-aware logic inline. The artisan warn line now includes the searched-character list when alt mode is on — *"Tax code 'XYZ' not found for character N (searched M linked characters: ...)"* — so failure cases surface the eligible-id set in the operator output.

### 🚀 Permanent backstop

**New `mining-manager:validate-lifecycle-integrity` daily cron.** Permanent backstop against the class of bug that produced the lifecycle status incident: walks `moon_extractions` rows updated in the last 14 days (configurable via `--days`), computes the expected status via the same `fractured_at + 50h` math the runtime helpers use, and warns when persisted status diverges. With `--fix`, applies corrections in place.

Scheduled daily at 03:00 UTC via `ScheduleSeeder` with the `--quiet-ok` flag (no output when there's nothing to report — so the daily cron line stays a no-op when everything's healthy). Non-zero exit code on divergences so SeAT's schedule history reflects "needs attention" even when stdout is quiet.

Three flags:
- `--fix` — apply corrections in place. Each correction logged at INFO with from/to status.
- `--quiet-ok` — suppress success output. Used in the cron schedule line.
- `--days=N` — bound the audit window for performance on large installs (default 14).

Statuses skipped: `'cancelled'` (operator-applied; not derivable from time) and `'fractured'` (legacy/transient).

Diagnostic surfacing: the cron's category in Health Checks → Scheduled Jobs is `integrity` — distinct from `moon` / `metenox` / `tax` / etc. — so a failing audit stands out as a data-integrity signal rather than a routine extraction op.

Operator workflow when the cron flags a divergence:
1. Open Diagnostic → Health Checks → see the `integrity` cron's last exit code.
2. Run `php artisan mining-manager:validate-lifecycle-integrity` manually to see the divergence list.
3. Investigate the rows, or re-run with `--fix` to auto-correct.

### ⚙️ Modified surfaces

- `src/Services/Notification/NotificationService.php` — new `describeChannelGateFailure()`; `send()` skip carries a real reason; `hasAnyEnabledWebhook()` logs swallowed exceptions
- `src/Services/Moon/MoonExtractionService.php` — `determineStatus()` rewritten + signature change + caller updated
- `src/Services/Tax/WalletTransferService.php` — `processTransaction()` + `manualMatch()` now alt-aware; new `getCharacterIdsForUserOf()` + `sharesSeatUser()` helpers; INFO audit log on alt-credited payments
- `src/Services/Configuration/SettingsManagerService.php` — `getPaymentSettings()` + `getGeneralSettings()` expose `accept_alt_characters`; `updateGeneralSettings()` whitelist extended
- `src/Console/Commands/VerifyWalletPaymentsCommand.php` — alt-aware match parity with the service; enriched warn output naming the searched-character set
- `src/Console/Commands/ValidateLifecycleIntegrityCommand.php` — new (daily integrity cron)
- `src/Http/Controllers/SettingsController.php` — validation + checkbox conversion for `payment_accept_alt_characters`
- `src/Http/Controllers/DiagnosticController.php` — `integrity` category in `systemStatusScheduledJobs()` categoriser
- `src/Database/Seeders/ScheduleSeeder.php` — daily 03:00 UTC entry for the validator with `--quiet-ok`
- `src/MiningManagerServiceProvider.php` — `ValidateLifecycleIntegrityCommand` registered
- `src/Resources/views/settings/tabs/general.blade.php` — new alt-payments toggle below auto-match
- `src/Resources/views/taxes/index.blade.php`, `taxes/details.blade.php`, `events/calendar.blade.php`, `moon/calendar.blade.php`, `ledger/index.blade.php` — modal `appendTo('body')` patches (4 call sites + 1 event handler)

### ⚠️ Compatibility

- **Fully additive.** No existing schema changes. No public API change. No breaking setting changes. No new ESI scopes.
- New setting `payment.accept_alt_characters` defaults to `true` — the alt-aware behaviour is on automatically; operators who want strict mode opt in via Settings → General.
- `determineStatus()` signature is backward-compatible — `$existing` is optional with default `null`, so any external code calling the old signature keeps working.
- The validator cron's schedule row is seeded via `firstOrCreate` (canonical `AbstractScheduleSeeder` pattern) — existing operator cron customisations are preserved.
- The modal `appendTo('body')` patch is purely additive — modals that were working continue to work; the broken ones now also work.

### 🔧 Operator recipes

**Re-run historical payment matching** to recover alt payments that were dropped on the floor before deploy:
```bash
docker exec -it seat-docker-front-1 php artisan mining-manager:verify-payments --days=30 --auto-match
```
`--days=30` covers a month of wallet history. Catches alt payments retroactively now that the matcher is broader.

**Manually pair a specific transaction to a specific tax row** (handy for the double-payment-from-two-alts edge case where you want to control which transaction credits):
```php
// in tinker
app(\MiningManager\Services\Tax\WalletTransferService::class)->manualMatch($transactionId, $taxId);
```
Uses the alt-aware sharesSeatUser check; logs an audit line; returns true on success. There's no UI for this in v2.0.2 — if alt-payment double-sends become recurring, a UI control would slot into v2.0.3.

---

## [2.0.1] — 2026-05-26 — The Ecosystem Era: Polish Pass

Polish on top of v2.0.0's ecosystem features: faster director workflows (Discord role picker, notification routing map, Metenox cargo readout), cross-plugin event publishing, and per-surface quality lifts (live local-time conversion, hardened jackpot rendering, aligned diagnostics). All additive, no new ESI scopes.

### 🎉 Headline features

**Inline Discord Role Picker** — Each of the 17 notification types with `has_role_ping: true` (tax / event / moon / theft / report families) now has a "Pick" button next to its Discord Role ID input. Click it → an inline list of every Discord role known to your SeAT install slides down. Pick one → the snowflake fills the input → done. No more "enable Developer Mode in Discord, right-click role, Copy ID, paste here, repeat × 17". Detects all installed providers via table presence (`discord_roles` for SeAT Broadcast, `seat_connector_sets` for warlof/seat-connector, legacy `warlof_discord_connector_roles`). Any combination is supported; role lists merged + deduped by Discord snowflake. One AJAX fetch per page load, shared cache across all pickers. Picker buttons render conditionally on detected providers — installs with no Discord plugin keep the plain text input as the fallback.

**Moon Extraction EventBus Publishing** — Three new events published via Manager Core's Topics facade, fired exactly once per extraction per lifecycle stage:
- **`mining.extraction_ready`** — chunk has fractured, 48h fleet-able mining window opens
- **`mining.extraction_unstable`** — final 2h capital-safety window before expiry (48-50h after fracture)
- **`mining.extraction_expired`** — window closed, no more mining

Rich payload per event: extraction_id, moon_id/name, structure_id/name, corporation_id (for visibility scoping), full lifecycle timestamps, auto_fractured / is_jackpot flags, estimated_value, effective status, `schema_version=1`, plus a `url` field deeplinking to MM's per-extraction detail page so subscribers can pivot operators straight there. New cron `mining-manager:scan-extraction-events` runs every 5 minutes and uses per-stage latches in the new `moon_extraction_event_log` table to publish only stages not yet latched. Catch-up logic backfills earlier stages if a drill is first observed in `unstable`/`expired`. Standalone-safe via `class_exists` guard on `\ManagerCore\Topics`.

**Notification Routing Map** (Settings → Routing Map) — Read-only delivery snapshot showing every notification type, the webhooks it fires through, the corp scope, and the Discord role that will actually be mentioned at send time. Resolved with the same precedence the dispatcher uses (L1 per-type role / L2 webhook legacy role; tax_invoice hard-blocked from role pings). Summary chips: total / globally enabled / delivering / "enabled but firing nowhere" (warning). Flags `extraction_at_risk` / `extraction_lost` as dormant when Manager Core or Structure Manager is missing. Resolved role pills show the role NAME + colour from the Discord provider, not the raw snowflake ID. Mirrors Structure Manager v2.0.0's pattern.

**Metenox Drill Cargo readout** (Director-only, with admin scope picker) — New sidebar page `Mining Manager → Metenox Cargo` (also as a tab on the Moon Extractions section). One card per Metenox Moon Drill, showing what's currently in the drill's `MoonMaterialBay` — every ore stack with quantity, **m³ volume**, ISK value at current market prices, and percent-of-cargo bars. Per-drill **bay fill indicator** with a color-graded progress bar (green/yellow/red) showing `X / 500,000 m³ · YZ% full`. Header chips: drill count · ISK in cargo · **Avg bay fill % (with critical-bay warning)** · oldest data sample. Drills sorted by ISK descending so the most valuable cargo shows first. ISK valuation uses MM's existing `PriceProviderService` (Manager Core's pricing when configured; Jita / Fuzzwork fallback), batched into one round-trip per page render. Cross-plugin contract: PluginBridge capability `mining.metenox.cargoSnapshot($structureId)` returns `[type_id => quantity]` for any Metenox. Data source is SeAT's existing `corporation_assets` table (~1h ESI cache). No new ESI scopes. **System labels** show solar-system names (joined from `solar_systems.name`) with the numeric id as a small muted suffix; falls back to id-only when the SDE row is missing.

**Scope model:** Directors see only the **Moon Owner Corporation**'s drills (matches the Past Extractions table convention — keeps the page and the `metenox_cargo_full` notification aligned). Operators with `mining-manager.admin` land on the same Moon Owner Corp default but get a **corp scope bar** above the chips: a dropdown of every corp with at least one Metenox plus an "All corps" aggregate option, a one-click "Back to Moon Owner" shortcut whenever they're off the default scope, and a hint that the picker only affects this page (notifications still scope to Moon Owner Corp). If the Moon Owner Corp isn't configured, directors see a warning with a one-click link to Settings; admins fall back automatically to the All corps view so they can still browse drills.

**Metenox Cargo Bay Full notification** — New `metenox_cargo_full` notification type fires when a drill owned by the Moon Owner Corporation crosses the configured fill-% threshold going up (default 85%, operator-configurable 50-99%). Yield-stopping warning specifically — drilling stops when the bay caps out but the structure itself stays safe (different from `extraction_at_risk` which is structure-safety). New cron `mining-manager:scan-metenox-cargo-fill` runs every 5 minutes, scoped to Moon Owner Corp only so the scanner and the page show the same set of drills. Dedup latch in the new `metenox_cargo_alert_state` table prevents repeat fires while still over threshold; resets implicitly when cargo is pulled (fill drops back below threshold). Includes ISK valuation of cargo in the bay + deeplink to the Metenox Cargo page. Standalone — no Manager Core or Structure Manager required (works on bare-MM installs).

Bay capacity is **500,000 m³** for every Metenox, sourced from `dgmTypeAttributes` (attribute 5693, Metenox-only) and cross-verified against EVE Ref's published value at https://everef.net/types/81826 ("Moon Material Output Bay Capacity: 500,000 m³"). At typical Metenox production rates (~1,500-2,000 m³/hour) the bay fills in ~10-14 days, so the default 85% threshold gives operators ~2 days of lead time before the bay caps and drilling stops.

**Local time auto-conversion + live countdowns** — New `eve-time.js` (copy from SeAT Broadcast v2.0.0 canonical) wraps every server-rendered EVE timestamp. Hover any timestamp → tooltip with full local time formatted via `Intl.DateTimeFormat` against the browser-detected IANA timezone (same mechanism Discord / Google Calendar / GitHub use; DST handled automatically). High-priority surfaces (active extractions, upcoming events, calendar, my-events) opt into an inline " · HH:MM local" pill via `data-show-local` for at-a-glance reading. New `eve-countdown.js` (MM original, ~80 LOC) replaces `Carbon::diffForHumans()` text with a 1-second tick loop. Color-graded: green (>1d), yellow (1d-1h), red+bold (<1h), muted grey (past target). Event create / edit forms gained an `Enter time in: [EVE/UTC | My local]` toggle. Live confirmation box shows both interpretations as the operator types. On submit JS rewrites the value to UTC-as-datetime-local so the server receives canonical UTC regardless of mode. DST-safe via the browser's IANA timezone.

**Diagnostic page aligned to the suite-wide standard** — Default landing tab is now **Health Checks** (renamed from "System Status"). Nav reordered: Tier 1 universal tabs first (Health Checks → Master Test → System Validation → Settings Health → Data Integrity → Tax Trace), then Notification Testing, then plugin-specific traces, then DEV-only "Test Data" (with red `DEV` badge). Every Tier 1 tab opens with a "What this tab does / When to use / Heads up" intro box. Default landing eager-loads Health Checks data on page open.

**Diagnostic page covers the new Metenox cargo subsystem** — Health Checks lists the scanner cron under a new `metenox` category and reports drill / MoonMaterialBay / alert-latch row counts in Data Counts. System Validation gets a dedicated "Metenox Cargo Subsystem" card with seven server-side health probes (type 81826 in invTypes, migration 000017 schema bits, solar_systems populated, threshold setting in 50-99 range, scanner cron registered, Moon Owner Corp set) plus an overall Healthy/Warnings/Critical pill. Settings Health now iterates the Notifications group so the new `notifications.metenox_cargo_full_threshold_pct` setting surfaces. Data Integrity gets three Metenox-specific checks: stale latch rows (alerted > 60 days ago), orphan latches (referencing structures no longer in corporation_structures), and orphan MoonMaterialBay asset rows (parent missing or wrong type). Notification Testing gains a `metenox_cargo_full` entry in the dropdown with realistic default test data (92.4% fill, 450k m³, 850M ISK) so operators can smoke-test the new alert end-to-end without waiting for a real drill to fill.

### 🎨 Quality of life

**Jackpot rendering hardened against custom SeAT themes** — 18 inline-styled jackpot elements across 6 blades (Report Jackpot button, JACKPOT banners, every "2x multiplier" indicator badge) converted to override-resistant `.mm-jackpot` / `.mm-jackpot-badge` / `.mm-jackpot-alert` CSS classes with `!important` on background/color/border + nested icon colour. Custom SeAT theme installs (`custom-layout.css`) that use `!important` on `.btn-warning` no longer wash the black text out, leaving "yellow text on yellow button" invisible-on-hover renderings.

**Help & Documentation refreshed** — New "Time display & timezones" section under Events with live browser-TZ readout. New "Metenox cargo readout" section under Moon Mining covering data source, refresh cadence, permission model, ISK valuation, cross-plugin contract. "What's New in v2.0.1" section on the Overview page so operators upgrading from v2.0.0 land on the feature summary first. Diagnostic page intro paragraphs on every Tier 1 tab.

### 📦 New files

- `src/Services/Events/MoonExtractionEventPublisher.php` — EventBus publisher
- `src/Console/Commands/ScanMoonExtractionEventsCommand.php` — scanner cron
- `src/Console/Commands/ScanMetenoxCargoFillCommand.php` — Metenox bay-fill scanner cron
- `src/database/migrations/2026_01_01_000016_create_moon_extraction_event_log_table.php` — per-extraction dedup latch
- `src/Database/migrations/2026_01_01_000017_add_metenox_cargo_full_notification.php` — `notify_metenox_cargo_full` column + `metenox_cargo_alert_state` dedup table
- `src/Services/DiscordRoleResolver.php` — role-source detector + lookup map
- `src/Services/Moon/MetenoxCargoService.php` — Metenox cargo reader + PluginBridge backing + fill % math
- `src/Resources/views/moon/metenox-cargo.blade.php` — director-only Metenox page
- `src/Resources/views/settings/partials/_routing_map.blade.php` — routing-map partial
- `src/Resources/views/settings/partials/_role_pill.blade.php` — resolved-role pill
- `src/Resources/assets/js/eve-time.js` — EVE → local tooltip / pill converter
- `src/Resources/assets/js/eve-countdown.js` — live-tick countdown widget

### ⚙️ Modified surfaces

- `MoonController` — new `metenoxCargo()` action gated on `mining-manager.director`
- `MiningManagerServiceProvider` — registers `ScanMoonExtractionEventsCommand` + new PluginBridge capability `mining.metenox.cargoSnapshot`
- `Database/Seeders/ScheduleSeeder` — wires the scanner cron (firstOrCreate)
- `Http/routes.php` — `/mining-manager/moon/metenox-cargo` placed before the `/{id}` catch-all
- `Config/Menu/package.sidebar.php` + `Resources/lang/en/menu.php` — Metenox Cargo sidebar entry
- `Resources/views/settings/{sidebar,index}.blade.php` — Routing Map tab
- `Resources/views/diagnostic/index.blade.php` — Health Checks renamed + default + 6 Tier-1 intro boxes
- ~10 events/* and moon/* blades — `.eve-time` + `.eve-countdown` wrap on every absolute time + live countdown surface
- `Resources/views/moon/{show,active,extractions,index}.blade.php` + `analytics/partials/moon-extraction.blade.php` + `settings/tabs/webhooks.blade.php` — 18 inline jackpot styles converted to `.mm-jackpot*` classes
- `Resources/views/help/index.blade.php` — three new sections (What's New, Time display, Metenox cargo)
- `Resources/assets/css/mining-manager-dashboard.css` — `.mm-jackpot*` + `.eve-countdown-*` + `.eve-time-local` + `.diag-tab-intro` primitives

### 🎯 Manager Core pricing centralization (added 2026-05-28)

Late addition to v2.0.1 closing the **"MC config lives in two places"** gap that v2.0.0 left behind. Single source of truth for which market + price type Mining Manager reads from is now Manager Core's `manager_core_pricing_preferences` table — operator changes in MC's UI propagate to MM's actual price reads within one cache flush cycle, not on the 4-hour scheduled refresh boundary.

**Pricing settings tab rewrite.** When `provider=manager-core` is selected, the "Manager Core Configuration" panel is now a **read-only status readout** pulling MM's current preference from MC via the new `pricing.getPreferenceForPlugin` bridge capability (Market / Price Type / Provider routing / admin-overridden flag), plus a prominent **"Configure pricing in Manager Core →"** deep-link button resolved via `pricing.preferencesUrl`. The Variant dropdown (min/max/avg/median/percentile) is gone entirely — only variant=min produces meaningful tax + payout values (lowest sell = real buy price for an instant market buy), now hardcoded in `CachePriceDataCommand`. The page-level Price Type dropdown is hidden via JS when `provider=manager-core` (MC's pref owns it).

**Boot-time preference seeding.** `MiningManagerServiceProvider::registerCrossPluginPricingSubscription` now also calls `pricing.registerPreference('mining-manager', $market, $priceType, ...)` when MC is the configured provider. Idempotent on MC side via the `admin_overridden` flag — operator edits in MC's UI are never trampled by this boot call. Same call fires on save-path via `SettingsController::updatePricing` so first save populates MC's table.

**Live cache invalidation via EventBus.** New `PricingPreferenceChangedHandler` (in `src/Services/Pricing/`) subscribes to MC's new `pricing.preference_changed` topic via `registerPricingPreferenceSubscription` boot method. Filters payload for `plugin_key='mining-manager'` (no-op for other plugins) and flushes `mining-manager:prices` + `mining-manager:moon-values` cache tags so the next read goes fresh through the bridge. Subscribed UNCONDITIONALLY when MC is installed — handler filters internally so a later operator switch to MC works without container restart.

**Centralized market resolver.** New `SettingsManagerService::resolveMcMarket()` is the single point of bridge integration for "where does MM look up its MC market?". Calls `pricing.getPreferenceForPlugin` once per request (static method-var cache) and falls back to `'jita'` literal on bridge-call failure. `getPricingSettings()['manager_core_market']` now transparently returns this value, so every downstream caller (`PriceProviderService`, `CachePriceDataCommand`, `DiagnosticController`, `MasterTestRunner`) sees MC's authoritative market without code changes. Closes a real consistency gap from earlier work where the cache populate honored MC's pref but the LIVE read path still used the stale local default.

**Jita fallback now actually works on the MC path.** Was effectively dead code before — `$currentMarket` always equalled `'jita'` from the stale local default, so the `if ($currentMarket === 'jita') return $prices;` early-return at `PriceProviderService.php:711` was always hit. With the new resolver returning MC's actual market, items that come back as 0 from a non-Jita market correctly retry through Jita as a per-item safety net.

**Dead local state cleanup.** Migration `2026_01_01_000018_drop_unused_mc_pricing_settings` deletes `pricing.manager_core_market` + `pricing.manager_core_variant` rows from `mining_manager_settings`. `SettingsController::updatePricing` stops writing them. Both were dropped from the UI in this same v2.0.1 cycle and the only remaining reader was switched to MC's bridge.

**Bridge version-check call removed.** `bridge.requireMinimumVersion('1.5.0')` had no signal — MC starts at 1.0.0, no older MC version exists, so the version comparison always passed. The `class_exists` guard at the top of `registerCrossPluginStructureAlerts` is the actual "is MC available?" gate. MC keeps the capability registered for any future major-rework scenario; MM just doesn't call it anymore.

**Per-plugin provider override consumer (added 2026-05-29).** Companion to MC's Option B work — Mining Manager now passes its plugin key (`'mining-manager'`) as the optional 4th arg to `pricing.getPrices` on every MC bridge call. When the operator sets a `provider_override` on Mining Manager's row in MC's Pricing Preferences page (e.g. routing MM through Janice for Jita while Structure Manager continues through Fuzzwork for the same Jita), MC consults the override and does a live upstream fetch through that provider instead of reading its local cache. Three call sites updated:
- `CachePriceDataCommand::syncFromManagerCore` (scheduled cache refresh, every 4h)
- `PriceProviderService::getPricesFromManagerCore` (live read path used by moon-value / tax / payout)
- `PriceProviderService::applyJitaFallback` (per-item Jita retry — uses the same override so the fallback is consistent with the primary read)

The MC Configuration status panel on Settings → Pricing also grows two new badges showing "per-plugin override" vs "market default (provider)" so the operator can see at a glance which routing is in effect. Reads the new `provider_override` + `market_provider` fields from MC's `pricing.getPreferenceForPlugin` response, with a defensive fall-through to the existing display if those fields are ever absent from MC's payload.

**Cache impact when override is set:** every MM cache refresh hits the override provider live (one batch upstream call per refresh cycle, every 4 hours via the scheduled cron). Acceptable bandwidth even with strict-rate-limit providers like Janice. When no override is set, MC reads its local cache (current behavior, unchanged).

**Operator workflow:** MC → Settings (set Janice API key) → MC → Pricing Preferences → find Mining Manager row → change "Provider Override" dropdown from "Use market's provider (Fuzzwork)" to "Janice" → Save → MC publishes `pricing.preference_changed` → MM's handler flushes the local cache → next cache refresh fetches through Janice. End-to-end self-serving — no MM-side restart required.

**Files added in this section:**
- `Services/Pricing/PricingPreferenceChangedHandler.php` (new, ~90 lines)
- `Database/migrations/2026_01_01_000018_drop_unused_mc_pricing_settings.php`

**Files modified in this section:**
- `Resources/views/settings/tabs/pricing.blade.php` — MC Configuration panel rewrite
- `Http/Controllers/SettingsController.php` — drops variant/market writes; new `pricing.registerPreference` call on save
- `MiningManagerServiceProvider.php` — new `registerPricingPreferenceSubscription` method; boot adds `pricing.registerPreference` call; `bridge.requireMinimumVersion` call removed
- `Services/Configuration/SettingsManagerService.php` — new `resolveMcMarket()` helper; `getPricingSettings()['manager_core_market']` now consults MC via bridge
- `Console/Commands/CachePriceDataCommand.php` — variant hardcoded to 'min'; market read via `getPricingSettings()`
- `Http/Controllers/DiagnosticController.php` — uses `getPricingSettings()` market resolver

**Requires Manager Core v1.0.0** (Manager Core's first stable release) with the new pricing capabilities (`pricing.getPreferenceForPlugin`, `pricing.preferencesUrl`, and the `pricing.preference_changed` topic published from `PricingPreferencesController`). Defensive try/catch on every bridge call — `resolveMcMarket()` falls back to `'jita'` literal if the capability call ever fails, so the Help page and pricing reads never error out.

### ⚠️ Compatibility

- **Fully additive.** No existing schema changes, no released migration touched, no public API change, no breaking setting changes.
- New `moon_extraction_event_log` table created on plugin boot via migration `000016`. Additive.
- New `metenox_cargo_alert_state` table + column on `mining_manager_settings` via migration `000017`. Additive.
- Migration `000018` deletes two now-unused settings rows (`pricing.manager_core_market`, `pricing.manager_core_variant`) — was operator-configurable in the UI in v2.0.0 but those dropdowns are gone in v2.0.1. Forward-only, idempotent.
- New schedule rows added once via `ScheduleSeeder` (`firstOrCreate` semantics — existing cron customisations preserved).
- Without Manager Core installed, the extraction scanner is a no-op and nothing changes from v2.0.0 behaviour. MM falls back to its own provider stack (SeAT / Fuzzwork / Janice).
- Metenox Cargo page is gated by `mining-manager.director`. No backfill required.
- Routing Map is read-only.
- Subscribers of the extraction events honour visibility scoping via the `corporation_id` field on each event payload.
- The MC pricing centralization is **transparent to existing installs** — first boot after upgrade calls `pricing.registerPreference` to seed MC's row from MM's existing settings; subsequent operator changes flow through MC's UI. Pre-existing operator MC-side preferences (if any) are preserved via the `admin_overridden` flag.
- **Zero impact on the rest of the plugin** — tax calculation, extraction tracking, theft detection, jackpot detection all unchanged.

---

## [2.0.0] — 2026-05-03 — The Ecosystem Era

Mining Manager becomes ecosystem-aware. It still works standalone, but when **Manager Core** is installed it uses centralised pricing via the PluginBridge contract, and when **Structure Manager** is installed it subscribes to structure-threat events and dispatches `extraction_at_risk` / `extraction_lost` alerts. Both integrations are optional; existing v1.0.3 installs upgrade cleanly.

### 🎉 Headline features

- **Cross-plugin alerts (MC + SM)** — `extraction_at_risk` (fuel critical, shield/armor/hull reinforced) and `extraction_lost` (refinery destroyed) notifications via Discord/Slack/Custom/EVE Mail. Includes attacker info, system security, fuel/timer details, severity-aware embed colors, and a one-click Structure Board deeplink to SM. Toggles auto-disable when either MC or SM is missing.
- **Master Test diagnostic** — one-click read-only smoke chain on the new default Diagnostic tab. ~26 checks across schema integrity, settings consistency, cross-plugin integration, pricing path, notifications, lifecycle, tax pipeline, and security hardening. Sub-30-second runtime. Pass/warn/fail/skip table with category badges + "Show only issues" filter.
- **Auto-match wallet payments toggle** — Settings → General → Payment Settings checkbox. ON (default) = listener applies matched payments automatically; OFF = matches detected and listed on Wallet Verification but require manual confirmation. Useful for installs wanting a human-review step.
- **Manager Core pricing integration** — when MC is the configured provider, MM consumes prices via `pricing.getPrices` capability. Boot-time idempotent re-subscribe with signature-cache fast path; staleness check on served prices (8h threshold) with structured warning logs.
- **Notification surface filled in** — `formatMessageForESI` now covers all 19 notification types (was ~60% pre-v2.0.0). EVE Mail recipients now get readable subjects + bodies for theft, jackpot, structure alerts, reports, etc., not raw JSON dumps.

### 🔄 Architectural changes

- **Three audit cycles** (cycle 1 hardening, cycle 2 cross-plugin contract drift, cycle 3 full audit Tier 1+2+3) shipped before this release. ~50 numbered findings across CRITICAL/HIGH/MEDIUM/LOW, all fixed.
- **Atomic compare-and-swap pattern** standardised across 4 race-prone sites: `StructureAlertHandler` dedup latches, `MoonController::reportJackpot`, `MoonExtractionService::sendMoonArrivalNotification`, `EventManagementService::updateEventStatuses` + manual paths. Same pattern across all 3 wallet-payment dispatch sites: `applyPayment`, `ProcessWalletJournalListener::handle`, `autoVerifyFromCorporationWallet`.
- **PluginBridge contract** fully respected — every cross-plugin operation (read, subscribe, unsubscribe, getPrice, getPrices, getTrend) routes through the documented capability surface. Direct `DB::table('manager_core_*')` queries eliminated.
- **Forward-only migration discipline** — 5 new migrations (000011-000015) for tax-code uniqueness, period_start backfill, orphan settings cleanup, discord_avatar_url add+drop. Migration 000001 untouched. Released-migration immutability rule honored.

### ⚠️ Compatibility notes

- **No breaking changes for standalone installs.** The plugin still works without Manager Core or Structure Manager — the cross-plugin features simply remain disabled and the relevant webhook toggles auto-grey-out in the UI.
- **`discord_avatar_url`** removed end-to-end. The field never worked correctly (was a duplicate of Discord's webhook UI avatar setting). Operators who tried to use it never got the override they expected; no behavior change in production. Forward-only migration 000015 drops the column.
- **`slack_webhook_url`** now requires `https://`. Slack webhooks have always been HTTPS-only at `hooks.slack.com`, so any existing valid value passes the new rule.
- **`ScheduleSeeder`** reverted to canonical SeAT v5 `firstOrCreate` semantics. The override that rewrote operator cron customizations on every plugin boot is gone. Existing installs keep whatever's currently in their `schedules` table (no behavior change on first upgrade).

### 🚀 What's next

- Pings plugin to subscribe to MM's events (Phase 3 of SM v2 roadmap, applies to MM too)
- Per-corp event webhook scoping (P6, deferred from v1.0.x cycles)
- EVE Mail channel for tax invoices to miners not in SeAT (planned for v2.1.0)

---

## Pre-2.0.0

A large audit and polish pass landed before v2.0.0 and rolled straight into it (no separate tag). The notification system was consolidated into a single dispatcher, the tax-lifecycle notifications (overdue, invoice) were fixed to actually fire, and robustness was hardened across the scheduled commands (locks everywhere, several race conditions closed). See the git history for the per-file detail.

## [1.0.3] - Event Accuracy, Period Awareness, Weekly Removal

Big release. Three parallel streams of work converged:

1. **Event tracking rebuilt** from the ground up. A new `event_mining_records` table materialises the exact mining activity qualifying for each event with all four scope filters (corp, location, time, ore category) applied at populate time. Tax attribution is now per-row — the modifier applies only to the actual event-window slice, not the whole day's mining. ISK saved during events is surfaced to miners on their pages and to directors on the dashboard.
2. **Bi-weekly tax period support matured.** The data layer already supported it; presentation and queries now do too. Period switches queue to a safe cutover date to prevent row collisions.
3. **Weekly tax period removed.** ISO weeks don't align to calendar months; the straddling weeks caused double-tax and chart aggregation problems. Biweekly covers the sub-monthly use case cleanly.

### Added

**Event System Refactor (Phases 1–3)**
- New `event_mining_records` table (migration `2026_01_01_000005`) — canonical record of which mining qualifies for each event. Populated by `EventMiningAggregator` with all filters baked in (corp + location + time + ore category). Moon events read `mining_ledger` (day-level observer data); belt/ice/gas events read SeAT's `character_minings` with datetime precision via `time` column.
- New `event_discount_total` column on `mining_ledger_daily_summaries` (migration `2026_01_01_000006`) — daily sum of ISK waived by event modifiers.
- New per-ore entries in `ore_types` JSON: `event_id`, `event_qualified_value`, `event_discount_amount`, blended `effective_rate`.
- New `mining-manager:backfill-event-records` artisan command — `--event=ID` / `--status=active|completed|planned` / `--fresh` for one-off rebuild after deploy.
- New `EventMiningAggregator` service — lazy-promoted via `MiningEvent::booted()` hook when any scope field (`type`, `corporation_id`, `solar_system_id`, `location_scope`, `start_time`, `end_time`) changes on save.
- `LedgerSummaryService::getEventAttributionForLedgerRow()` — per-row tax attribution. Modifier applies to the exact slice of mining that overlapped the event window, not to the whole day.
- Historical pricing preservation for non-moon events via proportional allocation from `mining_ledger.total_value` — backfilling an old event no longer rewrites ISK with today's prices.
- Event form **tax-compatibility panel** — badge row showing currently-taxed categories, reactive status block (🟢 full / 🟡 partial / 🔴 empty) based on the chosen event type, and a suggested event types list. Prevents running a "gas_huffing" event on an install that isn't taxing gas.
- Miner-facing event discount indicators:
  - **My Mining** — green callout "Event Discount Applied: you saved X ISK this period" + new orange small-box "Total Event Savings (All Time)" showing the running ISK total of tax waived from event participation across every event the user's characters have ever joined
  - **My Taxes** — top banner "Event discount applied this period: X ISK saved", plus per-ore "saved Y ISK" sub-line in the breakdown table
  - **My Events** — new full-width banner "Total tax saved from event participation: X ISK" near the top, plus a "Your tax saved: X ISK" line on every event card (active + completed sections)
  - **Ledger Summary** (director) — "incl. −X ISK event discount" under the Total Tax info-box
  - **Calculate Taxes** (admin) — Event Tax column now shows the real per-row discount (previously always 0 — column read a non-existent `event_tax_amount`)
  - **Director Dashboard charts** (Mining Tax, Event Tax) and **Member Dashboard** (Mining Income Last 12 Months) — gained a period-aware footnote under each chart when the install runs biweekly, clarifying that biweekly periods within each calendar month are summed into that month's bar.

**Savings-attribution helpers**
- `LedgerSummaryService::getTotalEventSavings($characterIds, $start = null, $end = null)` — fast sum of `mining_ledger_daily_summaries.event_discount_total` for a character set over an optional date range.
- `LedgerSummaryService::getEventSavingsByEvent($characterIds, $start = null, $end = null)` — walks `ore_types` JSON and returns `[event_id => ISK saved]` for per-event attribution (used by the My Events per-card line).

**Period Awareness (biweekly/weekly presentation)**
- `TaxController::myTaxes` resolves the configured period, queries by `period_start` (exact), falls back to oldest unpaid tax when the current period hasn't been invoiced yet, exposes all unpaid taxes to the view.
- My Taxes page uses period-aware labels everywhere — Current Balance card, Mining Breakdown header, Event Discount banner, "no tax this period" alert.
- New **"All Unpaid Periods" table** on My Taxes when more than one tax is outstanding — shows every period with amount, due date, status badge, details link.
- `TaxController::index` (director Tax Overview) shows period context in the summary header. On non-monthly setups: "Current Biweekly period: Apr 15-30, 2026" + an additional sub-line under "Collected" showing ISK attributable to the current active period specifically (vs. the existing calendar-month total).
- `TaxController::myTaxBreakdown` AJAX returns period-bound slice (`period_type` / `period_start` / `period_end` / `period_label` in response; legacy `month` key kept for backward compat).
- `getMyTaxBreakdownData` signature widened to `(array $characterIds, Carbon $start, Carbon $end)` — mining breakdown aligns with displayed period instead of calendar month.

**Period Switch Safeguard**
- New settings slots: `tax_rates.tax_calculation_period_pending` and `tax_rates.tax_calculation_period_effective_from`. Period-type changes queue instead of applying immediately — unless the admin checks a new "Apply immediately" override (intended for fresh installs).
- Effective date defaults to **day 3 of next month** for monthly/biweekly — lets the current scheme's day-2 previous-period calc complete before promotion. Prevents H2 data loss on biweekly → monthly switches.
- `TaxPeriodHelper::getPendingPeriodChange()` exposes the queued change; new partial `taxes/partials/_pending_period_switch_banner.blade.php` shows a yellow warning on every tax page while a switch is queued.
- Lazy promotion in `getConfiguredPeriodType()` — no cron needed; first tax-page load or calculate-taxes run on or after the effective date auto-promotes and logs the transition.

**Cleanups / Observability**
- `Cache::lock()` added to `mining-manager:generate-reports` and `mining-manager:update-extractions` (matches the 8 other commands that already had it).
- `Http::timeout(10)` added to the three previously-bare HTTP calls (Slack webhook + two Fuzzwork price GETs).
- Security badge on analytics systems table now uses 0.45 (CCP's actual high-sec threshold) instead of 0.5 — Tasabeshi et al. now correctly green.
- Log line on period promotion: `Mining Manager: Tax calculation period promoted biweekly → monthly (effective 2026-05-03, promoted on 2026-05-03)`.

### Fixed

- **Event tracking only counted 1 of 19 participants** — `EventTrackingService::updateEventTracking()` was comparing a DATE column against DateTime watermarks, silently excluding all rows after the first tick. Also dropped the self-defeating `last_updated` incremental watermark; method is now idempotent and runs the full event window every pass via `updateOrCreate`.
- **Events showed "Total Mined: 0 ISK"** — `event_participants.value_mined` column added (migration `2026_01_01_000004`) alongside the existing `quantity_mined`. Event Tracking Service now populates both from `mining_ledger.total_value`.
- **Event type didn't scope tax modifier to correct ore category** — added `EVENT_TYPE_ORE_CATEGORIES` constant on `MiningEvent` + `appliesToOreCategory()` helper. `mining_op` applies only to regular ore, `ice_mining` only to ice, etc. "Special Event" covers every currently-taxed category.
- **`character_infos.corporation_id` reads returned null** — latent bug since SeAT's 2019 schema change dropped that column in favor of `character_affiliations`. Fixed in `LedgerSummaryService::generateDailySummary` (was silently breaking guest-mining detection and corp-scoped event attribution), `EventMiningAggregator`, `MiningTax::getCorporationIdAttribute`, and `CharacterInfoService`.
- **Event charts displayed garbage (~92K ISK for a 3.87B event)** — three director/member dashboard charts computed event tax as `$event->total_mined × hardcoded 10% × modifier`, but `total_mined` is unit quantity not ISK. All three now read from the authoritative `event_discount_total` on daily summaries:
  - Director "Event Tax (12 Months)" chart
  - Member "Mining Income" chart `event_bonus` series
  - Events index "Total Value" KPI
  - My Events "Total Mined" / "Avg Per Event" stats
- **my-events.blade.php crashed with "Attempt to read property 'id' on null"** — the view used `auth()->user()->id` (SeAT user ID) as a character_id filter, so `$myParticipation` was usually null. Refactored to aggregate across all of the user's characters via `$characterIds` passed from the controller; rank computed across top participants by `character_id` match rather than a brittle `$p->id === $myParticipation->id`.
- **Events list showed "0 participants"** — `events/index.blade.php` used `$event->participants_count` (plural typo); column is `participant_count` (singular). Dropped the bogus `/ max_participants` suffix too (that column doesn't exist).
- **Retroactive daily-summary rebuilds showed zero event discount** — `getEventAttributionForLedgerRow` filtered candidate events to `status='active'` only, so rebuilding a past day's summary after the event had transitioned to `completed` found nothing. Now accepts `active` and `completed` (excludes `planned` and `cancelled`).
- **`event_discount_total` was zero for moon events — the actual root cause.** `LedgerSummaryService::getOreCategory()` returned generic strings (`'moon_ore'`, `'abyssal_ore'`, `'triglavian_ore'`) but `MiningEvent::EVENT_TYPE_ORE_CATEGORIES` (and `mining_ledger.ore_category`) use the specific-rarity values (`'moon_r4'`, `'moon_r8'`, ..., `'moon_r64'`, `'abyssal'`, `'triglavian'`). The ingestion commands (`ProcessMiningLedgerCommand`, `ImportCharacterMiningCommand`) already produced the correct specific values; only this view-layer helper drifted. Result: `MiningEvent::appliesToOreCategory('moon_ore')` always returned false, attribution lookup always returned null, and every daily summary had `event_discount_total = 0` regardless of event activity. Aligned the helper with the ingestion side. Verified on user's install: 31 daily summary rows now carry non-zero discounts totaling ~38.5M ISK across 19 miners for a single 48h moon event.
- **Calculate Taxes Event Tax column always showed 0** — the attribution prefetch map keyed on `$row->mining_date` via `sprintf '%s'`, but `EventMiningRecord` casts `mining_date` to Carbon (`'date'` cast). Carbon's `__toString()` emits `"YYYY-MM-DD HH:MM:SS"` while the entry-side lookup used `Carbon::parse($entry->date)->toDateString()` → `"YYYY-MM-DD"`. Keys never matched. Explicit `->format('Y-m-d')` on both sides now.
- **Wrongly-named migration file** — `2026_04_21_000001_add_value_tracking_to_events` renamed to `2026_01_01_000004_add_value_tracking_to_events` to match plugin's fixed-date-prefix + sequential-numbering convention. Also converted from anonymous class to named class (`AddValueTrackingToEvents`) matching the other 3 migrations.
- **Dead code paths removed**:
  - `ProcessMiningLedgerListener` (deprecated, never registered, never fired in SeAT v5)
  - Dead `character_infos.corporation_id` fallback branches in `MiningTax` + `CharacterInfoService` (column dropped in 2019, branches unreachable)

### Changed

- **Weekly tax calculation period removed.**

  *Why:* ISO weeks (Mon-Sun) don't align to calendar months. A week starting Apr 27 ends May 3, so the tax row covered mining from April 27-30 AND May 1-3. Three compounding problems followed: (1) straddling tax rows leaked accounting into the next month; (2) switching weekly → anything caused **double-tax** because the straddling row's May days overlapped with the first new-scheme row also covering May; (3) dashboard charts had to smear weekly row totals across adjacent months. Biweekly (1st-14th, 15th-end) covers the sub-monthly use case cleanly.

  *If your install was running weekly — what happens on upgrade:*
  1. **Auto-heal on first read.** The first tax-page load or `calculate-taxes` cron after the upgrade rewrites `tax_rates.tax_calculation_period` from `weekly` to `monthly` in the settings store, logging a warning: `Mining Manager: Auto-migrated tax_calculation_period from deprecated "weekly" to "monthly"...`. No admin action required.
  2. **Historical weekly rows preserved.** Existing `mining_taxes` rows with `period_type='weekly'` stay in the database forever. They remain visible in Tax History, Tax Details, My Taxes breakdown, and CSV exports — rendered with their original weekly labels (e.g. "Mar 3-9, 2026") via `MiningTax::formatted_period`.
  3. **No new weekly rows.** Going forward the plugin only writes `monthly` or `biweekly` rows.
  4. **Switching to biweekly** (if the admin prefers sub-monthly over monthly): open Settings → Tax Rates and change the dropdown. The change queues to day 3 of next month via the new period-switch safeguard (no collision with the auto-migrated monthly setting).

  *Defense in depth:* three layers of weekly coercion ensure no new weekly data can slip in:
  - Settings form validation rejects `weekly` (`in:monthly,biweekly`)
  - `SettingsManagerService::updateTaxRates` coerces `weekly` → `monthly` with a log warning if any caller bypasses the form
  - `TaxPeriodHelper::normaliseLegacyWeekly()` coerces `weekly` passed to internal methods (period bounds, calc-day checks, etc.)

  No schema migration required. `mining_taxes.period_type` is `string(20)`, not an enum.
- **Moon event corp filter semantics** now documented and uniform:
  - Miner's current corp must equal `event.corporation_id` for corp-scoped events (no miner-corp filter for global events)
  - Observer row corp (moon owner) is NOT required to match miner corp — a Corp-B miner at a Corp-A moon legitimately counts for a Corp-B event and for any global event, provided the moon row is in the source pool per `tax_selector`
  - Source pool for moon events follows `tax_selector`: `only_corp_moon_ore` → restrict to moon-owner corp's observers; `all_moon_ore` → any observer; `no_moon_ore` → no observer data
- **Non-moon event participation narrowed by `tax_selector`** — a gas event on an install with `tax_selector.gas=false` now produces no records (previously it silently tracked zero-tax activity). Event form warns on mismatch.
- **Event webhook includes ISK value mined** — previously moon-event notifications showed only quantity; now also reports ISK total where available.

### Known Limitations

- **Moon events stay day-level.** EVE's observer data is day-aggregated; the plugin cannot get sub-day precision on moon mining until CCP changes ESI. Documented in Help under Events → Time Granularity.
- **Non-moon events use SeAT fetch time**, not literal EVE mining time (character_minings doesn't carry the moment of mining). Good enough for events spanning several hours; noisy for sub-hour events.
- **Weekly removal does not delete historical rows.** They remain visible in Tax History and export reports forever (we don't touch released migrations).

### How it works

**ESI tells us WHAT is happening. The clock tells us WHEN to notify. `event_mining_records` tells us WHICH mining counts for which event.**

## [1.0.2] - Time-Based Moon Arrival Notifications

### Fixed
- **Moon arrival notifications silently missed when chunk arrived between cron ticks** -- The previous ESI-polling-based notification path was fragile. The import loop's `determineStatus()` would write `status='ready'` directly when `chunk_arrival_time` had passed, bypassing the transition-detection code that fired notifications. If ESI was stale, offline, or the cron timing was off, notifications were lost. Now decoupled from ESI entirely.

### Added
- **`mining-manager:check-extraction-arrivals` command** -- New lightweight cron running every minute. Pure time arithmetic, no ESI calls. Queries extractions whose stored `chunk_arrival_time` has passed and fires moon_arrival notifications. Idempotent via the `notification_sent` flag. Handles edge cases:
  - Arrivals between 2h ESI-poll ticks (fire within 60s of actual arrival)
  - ESI downtime (stored `chunk_arrival_time` is the source of truth)
  - Extractions imported directly as `'ready'` (notification catches up automatically)
  - Cron outages (backed-up arrivals fire when cron resumes)
- **`mining-manager:backfill-extraction-history` command** -- Reconstructs historical `moon_extraction_history` rows from EVE `MoonminingExtractionStarted` character notifications. When the plugin is installed on a corp that has months of pre-existing mining history, ESI only returns active/upcoming extractions; completed cycles can't be re-fetched. SeAT retains character notifications, though, so this command scans them, dedupes by `(structure_id, readyTime)`, matches each extraction to its corresponding fracture/cancel notification (manual via `MoonminingLaserFired`, auto via `MoonminingAutomaticFracture`, or `MoonminingExtractionCancelled`), computes actual mined values from `mining_ledger` where data exists, and inserts complete history rows. **Progress bars** for both the dedup pass (parsing YAML notifications) and the main processing pass (DB queries per extraction). Supports `--structure=ID` to scope to one structure, `--days=N` lookback window, `--dry-run` preview, and `--force` to recreate existing rows. Historical ISK prices are unknown so `estimated_value` fields are left NULL. Automatically invoked during `mining-manager:initialize` Phase 3 (historical backfill) when the user opts in.
- **Cancellation detection via EVE notifications** -- New `detectCancellations()` method on `MoonExtractionService` parses `MoonminingExtractionCancelled` character notifications (same pattern as existing fracture detection). When a director cancels an extraction in-game, the state system marks it `cancelled` within the next 2h poll cycle. The notification watchdog then skips it -- no false "Moon Chunk Ready" alert fires at the originally scheduled arrival time. `cancelled` is now a valid status alongside `extracting`, `ready`, `expired`. Runs automatically inside `update-extractions`. Follows the existing notification-parsing convention (`MoonminingLaserFired`, `MoonminingAutomaticFracture`, `MoonminingExtractionStarted`).
- **Architecture documentation** -- README and in-app Help docs now explain the two-system model:
  - State system (ESI-driven, every 2h): what EVE says is happening
  - Notification system (time-driven, every minute): when to notify
- **`--dry-run`, `--hours-back`, `--limit` flags** on the new command for testing and controlling dispatch volume.
- **Enhanced diagnostic logging** -- `updateExtractionStatuses()`, `sendMoonArrivalNotification()`, `sendMoonNotification()`, and `getMoonOwnerScopedWebhooks()` now emit structured `Log::info`/`Log::warning` entries at every decision point. Visible in SeAT Log Viewer (filter by Info level). Makes silent failures easy to diagnose.

### Changed
- **`sendMoonArrivalNotification()` now sets `notification_sent = true`** after successful dispatch, enforcing dedup across both entry points (old `updateExtractionStatuses` path and new `check-extraction-arrivals` cron). First caller wins, subsequent callers skip safely.
- **Archive command now archives cancelled extractions** -- previously `ArchiveOldExtractionsCommand` only archived `expired` and `fractured` statuses. Cancelled extractions (detected via `MoonminingExtractionCancelled` notification) accumulated in `moon_extractions` indefinitely because their originally planned `natural_decay_time` stayed in the future. Now handled via an OR branch: cancelled rows are archived 7 days after `updated_at` (the cancellation detection timestamp). Ensures `moon_extraction_history` is the single source of truth for past extractions regardless of final state.
- **Cancelled extractions display with a semantic badge** -- Moon show page now renders cancelled extractions with a dark badge and ban icon (`<i class="fas fa-ban">`) rather than falling through to the generic "warning" label.
- **Backfill command now correctly treats cancelled extractions as having zero mining** -- cancelled extractions never had a chunk to mine. If ledger activity exists in the cancelled extraction's time window, it belongs to a different (typically rescheduled) extraction. The backfill now sets `actual_mined_value`, `total_miners`, and `completion_percentage` to zero for cancelled rows regardless of what the ledger shows.
- **Moon show page history now unions both tables** -- previously the controller checked `moon_extraction_history` first and only fell back to `moon_extractions` if history was empty. Once any archived row existed, recently-expired extractions (still in `moon_extractions`, pending their 7-day archive cooldown) became invisible. The controller now queries both tables, dedupes by `chunk_arrival_time`, and merges into a single sorted list. Recently-terminal extractions appear immediately without waiting for archival. The 7-day archive cooldown is kept as-is to allow late ESI fracture data to settle.
- **"Value at Arrival" now correctly preserved and displayed** -- The `estimated_value_pre_arrival` column on `moon_extractions` (→ `estimated_value_at_arrival` on `moon_extraction_history`) was being overwritten every 12 hours by `RecalculateExtractionValuesCommand`, defeating its purpose as a historical snapshot. Three fixes:
  1. `CheckExtractionArrivalsCommand` (every-minute cron) now snapshots the current `estimated_value` into `estimated_value_pre_arrival` at the moment the chunk arrives — one-time, idempotent, only runs if the field is NULL. This locks in the arrival-time price ~60s after actual arrival.
  2. `RecalculateExtractionValuesCommand` now only updates `estimated_value_pre_arrival` for extractions whose `chunk_arrival_time` is still in the future. Once arrived, the snapshot is frozen.
  3. Moon show page history table column renamed from "Estimated Value" to "Value at Arrival" and now reads `estimated_value_at_arrival` (archive) / `estimated_value_pre_arrival` (pending archive) with fallback to `final_estimated_value` or N/A.
- **Completion % baseline fixed** -- was calculated against `estimated_value` (current running value, drifts with market) — now uses `estimated_value_pre_arrival` (locked at arrival) for historically accurate completion measurements. The chunk had a specific ISK value when it arrived; completion % now measures what fraction of THAT value was captured before despawn. Falls back to `estimated_value` for rows without arrival snapshots.
- **Fixed narrow mining window + cancelled-attribution bug in `calculateActualMined` helpers** -- three separate copies of this helper (backfill command, moon show controller, archive command) all had the same two issues: (1) searched only the 3-hour pre-fracture window instead of the full 72-hour mining lifecycle, missing most actual mining activity, (2) counted ledger activity for cancelled extractions as if they had been mined. All three now use a 72h window from `chunk_arrival_time`, query by `observer_id = structure_id` for precise attribution, and return zeros for cancelled rows.
- **Past Extractions (Archived) table — interactive DataTables + MOC scoping + Structure column** -- the archived history table on `/mining-manager/moon` is now filtered to Moon Owner Corporation only (other directors' private moons on shared SeAT installs no longer leak through). Added a Structure column showing station/refinery names (batch-loaded via `MoonExtraction::loadDisplayNames()` — no N+1). Table uses jQuery DataTables for client-side sorting (all columns, with numeric `data-order` attributes on dates/values/progress bars for correct sort semantics), full-text search across all columns, a Status filter dropdown (auto-populated from the visible badge text), and pagination (10/25/50/100/All). Default sort is chunk arrival descending.
- **`mining-manager:backfill-extraction-history` now filters by Moon Owner Corporation** -- resolves MOC from settings, pre-loads the set of structure IDs owned by that corp, and skips notifications for any other structure during the dedup pass. Rejects `--structure=ID` for structures not owned by MOC. Reports a count of skipped foreign-corp notifications. Fully dynamic — if MOC changes in Settings, next run uses the new value.

### How it works
**ESI tells us WHAT is happening. The clock tells us WHEN to notify.**

## [1.0.1] - Notification & Event Fixes

### Fixed
- **Ghost webhook / duplicate report notifications** -- Monthly report cron ran daily instead of monthly, generating identical reports every day and dispatching to all webhooks. Changed to day 9 of month (7 days after finalize-month for collection % to mature). Added dedup guard with `--force` override.
- **Moon arrival notifications silently never sent** -- Cron command had a duplicate status-transition method that bypassed the notification dispatcher. Extractions transitioned to "ready" but no Discord/Slack notification ever fired. Now delegates to the service's method which includes notification dispatch.
- **Events stuck in PLANNED status** -- No automatic status transitions existed. Events never moved from planned to active to completed unless manually clicked. Added auto-transition logic to the cron with event_started and event_completed notification dispatch.
- **Event location scope broken for constellation/region** -- Constellation and region-scoped events silently failed because the code compared a constellation/region ID directly against solar system IDs. Added spatial hierarchy resolution via mapDenormalize with 24h caching.
- **Role ping ignoring per-type settings** -- Both NotificationService and WebhookService had a legacy fallback that pinged the webhook's discord_role_id even when the per-type "Ping Role" toggle was OFF. Per-type settings are now authoritative in both dispatchers.
- **Manual report dispatch to wrong channel** -- Hidden webhook picker in report generation form silently submitted the first webhook ID. Removed the picker entirely; dispatch is now subscription-driven via webhook configuration.
- **Tax notification scoping** -- Tax notifications via NotificationService were dispatched to all enabled webhooks regardless of corporation. Now scoped to the Moon Owner / Tax Program Corporation, consistent with moon and theft notification scoping.
- **Wallet division showing hangar name** -- Payment instructions displayed hangar division name (e.g. "Handouts") instead of wallet division name (e.g. "Taxes and Bills") because the query didn't filter by `type='wallet'`.
- **Silent event notification failure** -- `sendBroadcast()` checked `general.corporation_id` which was often empty at global scope. Now uses `getTaxProgramCorporationId()` (reads `general.moon_owner_corporation_id`).

### Added
- **Auto tax code generation** -- Tax codes are now automatically generated when invoices are created. The manual `generate-tax-codes` command remains as a fallback.
- **`getTaxProgramCorporationId()` accessor** -- Single canonical method on SettingsManagerService for resolving the tax program / moon owner corporation. All legacy `general.corporation_id` fallback patterns consolidated.
- **`getMoonOwnerScopedWebhooks()` helper** -- Shared webhook filtering for moon, theft, and tax notifications. Ensures webhooks from other directors' corps on the same SeAT install are excluded.
- **Event location resolution on MiningEvent model** -- `getMatchingSystemIds()`, `applyLocationFilter()`, `matchesSystem()` methods resolve constellation/region scopes to system ID lists via mapDenormalize.
- **Audit logging for direct webhook dispatch** -- Moon, theft, and report notifications now log to `mining_notification_log` (previously only tax and event notifications were logged).
- **Report dedup guard** -- `GenerateReportsCommand` skips generation if a report for the same period+type already exists. Use `--force` to override.
- **`--force` flag on generate-reports** -- Allows intentional regeneration of existing reports.

### Changed
- **Event cron frequency** -- `mining-manager:update-events` changed from every 2 hours to every minute for timely status transitions and notifications.
- **Report cron frequency** -- `mining-manager:generate-reports` changed from daily to day 9 of month at 4:05 AM.
- **`generate-tax-codes` default scope** -- Without `--month`, now scans ALL unpaid taxes missing active codes instead of only the previous month.
- **Report "Send to Discord" UI** -- Removed webhook picker from both generate and show pages. Dispatch is now controlled entirely by webhook subscriptions (notify_report_generated flag). Shows informational list of subscribed webhooks.
- **Event notifications scope** -- Event notifications (created/started/completed) remain globally dispatched. All other notification types (moon/theft/tax) are scoped to the Moon Owner Corporation.

## [1.0.0] - Initial Release

### Initial Release

**Core Systems**
- Mining ledger processing with automated price lookups from multiple market data sources (SeAT, Fuzzwork, Janice, Manager Core)
- Daily summaries as single source of truth for all tax calculations
- Per-ore category tax rates (moon R4-R64, regular ore, ice, gas, abyssal, triglavian)
- Multi-corporation support with per-corp tax rates and tax selectors
- Guest mining detection with separate global tax rates (tied to Moon Owner Corporation)
- Event tax modifiers for mining operations (percentage-based discounts/surcharges)
- Tax code generation with wallet payment verification and auto-reconciliation
- Orphan moon ore reconciliation against Moon Owner Corp observer data

**Moon Mining**
- Moon extraction tracking with ore composition and estimated values
- Jackpot detection -- automatic (daily scan of mining data for +100% variant ores)
- Manual jackpot reporting -- members can report jackpots from arrived extractions
- Jackpot verification -- auto-detection verifies manual reports, marks unverified if no data found
- Moon chunk arrival and jackpot Discord/Slack webhook notifications
- Extraction calendar view, active extractions dashboard with auto-refresh
- Moon value calculator/simulator
- Ready-to-fracture and unstable extraction alerts

**Tax System**
- Corporation tax model: Moon Owner Corp observers for moon tax, per-corp rates for configured corps
- Guest miner tax rates in General Settings (global, tied to Moon Owner Corporation)
- 0% guest rate means actual zero tax (not fallback to corp rate)
- Tax calculation from daily summaries (Calculate button) or full regeneration (Recalculate button)
- Payment code generation with configurable prefix
- Tax code mixed-length support (6, 8, 10, or 12 characters) with automatic detection of all active lengths during wallet matching
- Configurable minimum tax amount with exempt/enforce behavior
- Wallet payment verification with tolerance matching and dismissed transaction tracking
- Manual payment entry with two modes: record payment (existing invoices with partial payment support) and manual entry (ad-hoc mid-period settlements for characters leaving corp)
- Tax exemption threshold for small miners
- Tax reminders, invoices, and overdue notifications via Discord/Slack
- Tax announcement notification for all members when new invoices are generated (no ISK amounts, links to My Taxes and How to Pay)

**Mining Events**
- Create mining events with participant tracking and leaderboards
- Tax modifier support (percentage discount/surcharge during events)
- Event lifecycle notifications (created, started, completed)

**Reports & Analytics**
- Daily, weekly, monthly reports with PDF, CSV, and JSON export
- Scheduled report generation with Discord/Slack webhook delivery
- Corporation dashboard with 12-month charts and statistics
- Mining leaderboards and per-character analytics
- Analytics data tables with corporation names, region names via SDE lookup
- Weekly activity heatmap with non-SeAT character name resolution via ESI/zKill
- Comparative analysis: period vs period, miner vs miner, system vs system, ore vs ore

**Notifications & Webhooks**
- Multiple webhook support -- each with independent event toggles
- Discord role pinging with personal vs broadcast notification modes
- Ping content options: show tax amount or general notice with link
- Individual/General scope labels on all notification types in settings UI
- 15 notification types: tax (generated, announcement, reminder, invoice, overdue), moon (arrival, jackpot), events (created, started, completed), theft (detected, critical, active, resolved), reports
- Supported channels: Discord webhooks and Slack (EVE Mail channel is not currently available)
- Unified notification testing panel in diagnostics with all 15 types

**Theft Detection**
- Detect unauthorized mining at corporation moons
- Severity classification (medium, high, critical)
- Active theft monitoring with activity tracking
- Incident management with resolution tracking

**Diagnostics**
- 15-tab diagnostic suite:
  - Test Data -- generate and manage test data
  - Price Provider -- test and compare price sources
  - Cache Health -- price cache status and staleness detection
  - System Validation -- verify configuration and dependencies
  - Settings Health -- audit settings for inconsistencies
  - Tax Trace -- daily summary inspection and live recalculation comparison
  - Data Integrity -- check for orphaned or inconsistent records
  - Valuation Test -- compare ore valuations across providers
  - System Status -- scheduler health and queue monitoring
  - Notification Testing -- unified panel with all 15 notification types and production-parity formatting
  - Moon Extractions -- debug extraction data, notifications, and fractured_at timestamps
  - Tax Pipeline -- trace the full tax calculation pipeline from ledger to invoice
  - Theft Detection -- inspect theft scan results and active monitoring
  - Event Lifecycle -- debug mining event state transitions and participant data
  - Analytics & Reports -- verify report generation and analytics data integrity

**Settings**
- Moon Owner Corporation configuration for moon tax scoping
- Per-corporation tax rates via Switch Corporation Context
- Tax selector (all moon ore / only corp moon ore / no moon ore + regular ore, ice, gas, abyssal, triglavian)
- Configurable price provider (SeAT, Fuzzwork, Janice, Manager Core)
- Payment settings (wallet division, match tolerance, grace period)
- Display settings (currency decimals, pagination, compact mode)

**Documentation**
- Built-in Help & Documentation page with comprehensive guides
- How to Pay Taxes (member guide)
- How to Collect Taxes (director guide)
- Corporation Tax Model explanation with flow table
- Webhooks & Notifications setup guide
- CLI commands reference

**Technical**
- First-time setup wizard (`mining-manager:initialize`) with settings verification, current month data population, and optional historical backfill
- 31 artisan commands with 21 automated scheduled tasks
- Data backup and restore commands (`mining-manager:backup-data`, `mining-manager:restore-data`)
- SeAT 5.x permission integration (4-tier: view, member, director, admin)
- Reprocessing calculator with batch support for compressed ores
- Full settings cache management with per-corporation context
