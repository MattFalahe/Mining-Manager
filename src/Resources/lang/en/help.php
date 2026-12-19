<?php

return [
    // Page Title
    'help_documentation' => 'Help & Documentation',
    'navigation' => 'Navigation',
    'search_placeholder' => 'Search help documentation...',

    // Navigation Items
    'overview' => 'Overview',
    'getting_started' => 'Getting Started',
    'plugins' => 'Plugins & Ecosystem',
    'dashboard' => 'Dashboard',
    'tax_system' => 'Tax System',
    'mining_events' => 'Mining Events',
    'moon_mining' => 'Moon Mining',
    'theft_detection' => 'Theft Detection',
    'analytics_reports' => 'Analytics & Reports',
    'settings' => 'Settings',
    'cli_commands' => 'CLI Commands',
    'permissions' => 'Permissions',
    'faq' => 'FAQ',
    'troubleshooting' => 'Troubleshooting',

    // Common
    'tip' => 'Tip',
    'note' => 'Note',
    'important' => 'Important',
    'example' => 'Example',

    // Overview Section - Plugin Information
    'plugin_information' => 'Plugin Information',
    'plugin_author' => 'Matt Falahe',
    'plugin_author_email' => 'mattfalahe@gmail.com',
    'plugin_license' => 'GPL-2.0',
    'github_repository' => 'GitHub Repository',
    'full_changelog' => 'Full Changelog',
    'report_issues' => 'Report Issues',
    'readme' => 'README',
    'partner_title' => 'Support my work',
    'partner_desc' => 'I\'m an EVE Online Partner. Mining Manager is free and stays free, but if you want to support my work on it and the other plugins, enter my creator code at checkout when you buy something in the <a href="https://store.eveonline.com/" target="_blank" rel="noopener">EVE Online store</a>. It costs you nothing extra.',
    'partner_copy' => 'Copy',
    'partner_copied' => 'Copied',
    'partner_case' => 'Capitals or not, either works.',
    'support_the_project' => 'Support the Project',
    'support_star' => 'Star the GitHub repository',
    'support_issues' => 'Report bugs and issues',
    'support_features' => 'Suggest new features',
    'support_contribute' => 'Contributing code improvements',
    'support_share' => 'Share with other SeAT users',

    // Overview Section - Welcome
    'welcome_title' => 'Welcome to Mining Manager',
    'welcome_desc' => 'Your comprehensive mining management and tax collection system for EVE Online corporations using SeAT.',

    // Overview Section - What is
    'key_benefits' => 'Key Benefits',
    'key_benefits_desc' => 'Automated tax calculation, wallet payment verification, moon extraction tracking, theft detection, Discord/Slack notifications, and comprehensive analytics.',

    // Overview Section - Core Features
    'core_features' => 'Core Features',
    'feature_ledger' => 'Mining Ledger',
    'feature_ledger_desc' => 'Track all mining with volume, quantity and ISK value per character. The Mining Summary shows a month two ways: everything a corporation\'s miners mined, wherever they mined it, or the moon ore its refineries recorded, non-members included and split by class. Members see only their own characters in both. All mining can be narrowed to one kind of ore or to where moon ore came from, and while the Moon Owner bills twice a month the page shows one half of the month at a time, or the whole month with each half\'s tax.',
    'feature_tax' => 'Tax Management',
    'feature_tax_desc' => 'Calculate and collect mining taxes with configurable rates, tax codes, wallet verification, and accumulated mode for alt grouping.',
    'feature_moon' => 'Moon Mining',
    'feature_moon_desc' => 'Track moon extractions, compositions, ore classifications (R4-R64), quality ratings, and structure assignments.',
    'feature_events' => 'Mining Events',
    'feature_events_desc' => 'Run mining operations with a tax discount or surcharge, narrowed to days, refineries, ore and people, with sign-ups and final results.',
    'feature_analytics' => 'Analytics & Reports',
    'feature_analytics_desc' => 'Comprehensive charts, moon utilization analysis, pool vs mined comparisons, and ore popularity tracking.',
    'feature_theft' => 'Theft Detection',
    'feature_theft_desc' => 'Monitor unauthorized mining on corporation moons and track active theft incidents with automated alerts.',

    // Getting Started
    'getting_started_intro' => 'Welcome to the SeAT Mining Manager! This guide will help you get started with managing your corporation\'s mining operations.',
    'what_is_mining_manager' => 'What is Mining Manager?',
    'what_is_mining_manager_desc' => 'Mining Manager is a comprehensive SeAT plugin designed to help EVE Online corporations track mining activities, calculate and collect taxes, organize mining events, monitor moon extractions, detect unauthorized mining, and provide detailed analytics on mining performance.',

    // Quick Start Steps
    'quick_start_guide' => 'Quick Start Guide',
    'step_1_title' => 'Set Up Your Corporations',
    'step_1_desc' => 'Under Settings, Setup, pick the Moon Owner Corporation, the one that owns your refineries, and add every other corporation whose members you tax. Under Pricing, choose a price provider and market.',
    'step_2_title' => 'Set the Tax Profiles',
    'step_2_desc' => 'Under Settings, Tax profiles, give each corporation and the Global profile a billing period, a payment code prefix and a rate for each kind of ore: moon ore by rarity (R64 to R4), ore, ice, gas, abyssal and triglavian ore. Untick what a profile should not tax.',
    'step_3_title' => 'Set Billing and Payments',
    'step_3_desc' => 'Settings, Billing has the exemption and minimum tax, due dates, reminders and payment codes. Settings, Payments has the wallet division payments arrive in and how they are matched to bills.',
    'step_4_title' => 'Grant Permissions',
    'step_4_desc' => 'Set up permissions for your members using SeAT\'s ACL system. Assign view, member, director, or admin roles as appropriate.',
    'step_5_title' => 'Start Mining',
    'step_5_desc' => 'Members can now start mining! The system will automatically track all mining activities from ESI and calculate taxes based on your configuration.',
    'getting_started_tip' => 'Mining ledger data is fetched from ESI automatically. The scheduled command processes new data every 30 minutes.',

    // Quick Links
    'quick_links' => 'Quick Links',
    'calculate_tax' => 'Calculate Tax',
    'view_events' => 'View Events',

    // Dashboard Guide
    'dashboard_guide' => 'Dashboard Overview',
    'dashboard_intro' => 'The dashboard is your central hub for monitoring mining activities. It provides different views for regular members and directors.',
    'member_dashboard' => 'Member Dashboard',
    'member_dashboard_desc' => 'As a regular member, your dashboard shows:',
    'personal_stats' => 'Personal Statistics',
    'personal_stats_desc' => 'Your mining totals, tax owed, and personal rankings',
    'tax_status' => 'Tax Status',
    'tax_status_desc' => 'Current tax balance, payment status, and deadlines',
    'recent_activity' => 'Recent Activity',
    'recent_activity_desc' => 'Your recent mining operations and ledger entries',
    'upcoming_events' => 'Upcoming Events',
    'upcoming_events_desc' => 'Mining events you\'re registered for',
    'director_dashboard' => 'Director Dashboard',
    'director_dashboard_desc' => 'As a director, your dashboard includes:',
    'corp_overview' => 'Corporation Overview',
    'corp_overview_desc' => 'Total mining volume, value, and tax collection statistics',
    'top_miners' => 'Top Miners',
    'top_miners_desc' => 'Leaderboard of most productive miners',
    'tax_collection' => 'Tax Collection',
    'tax_collection_desc' => 'Outstanding taxes, payment rates, and delinquent members',
    'active_events' => 'Active Events',
    'active_events_desc' => 'Currently running mining events and participation',
    'dashboard_charts' => 'Director Dashboard Charts',
    'dashboard_charts_desc' => 'The director dashboard includes several 12-month charts:',
    'chart_mining_tax' => 'Mining Tax (12 Months) - Shows tax collected vs tax owed per month. The current month uses daily summaries for live estimates; past months show finalized data.',
    'chart_mining_performance' => 'Corp Mining Performance - Total mining value across all corporation characters per month.',
    'chart_moon_mining' => 'Moon Mining Performance - Moon ore value mined per month, tracked separately from regular ore.',
    'chart_event_tax' => 'Event Tax Impact - Shows how mining events affected tax amounts through bonus modifiers.',
    'chart_mining_by_group' => 'Mining by Group - Breakdown of mining value by ore category (Moon, Ice, Gas, Regular).',
    'chart_mining_by_type' => 'Mining by Type - Top 10 most mined ore types by value.',
    'dashboard_note' => 'The dashboard updates automatically as new ESI data is processed. Dashboard data is cached for 5 minutes to keep pages fast. Today\'s mining data appears immediately even before daily summaries are generated.',

    // Tax System
    'tax_system_explained' => 'Tax System Explained',
    'tax_system_intro' => 'The tax system automatically calculates what each member owes based on the value of ore they\'ve mined and the configured tax rates. Daily summaries are the single source of truth for all tax calculations and invoices. Display pages (Dashboard, Calculate Taxes) supplement today\'s data directly from the mining ledger when the daily summary for today hasn\'t been generated yet, so current-day mining is always visible without waiting for the next summary run.',

    // How the Tax Chain Works
    'how_taxes_work' => 'How the Tax Chain Works',
    'tax_chain_intro' => 'Mining tax follows a clear chain from ESI data to final payment:',
    'tax_step_1_title' => '1. Mining Data is Fetched',
    'tax_step_1_desc' => 'The process-ledger command runs every 30 minutes and fetches mining data from ESI corporation mining observers. Each entry records the character, ore type, quantity, date, and solar system.',
    'tax_step_2_title' => '2. Prices are Applied',
    'tax_step_2_desc' => 'The update-ledger-prices command runs daily at 1:00 AM and applies current market prices to each mining entry. Prices come from your configured price provider (SeAT, Fuzzwork, Janice, or Manager Core) using the selected price type (sell, buy, or average) from your chosen market hub. If a price is not available on your configured market, the system falls back to Jita prices automatically. If the provider stops answering altogether, the fallback price provider set under Settings > Pricing prices instead, and when that cannot help either the cached prices are kept as they are.',
    'tax_step_3_title' => '3. Daily Summaries are Generated',
    'tax_step_3_desc' => 'The update-daily-summaries command (1:30 AM) creates per-character, per-day summaries containing: total ISK value, per-ore breakdown with tax rates, event modifiers, and estimated tax. Each day is taxed by the profile of the corporation the pilot was in that day, as the profile is set now, so a changed rate shows the next time the day is built. A day already billed keeps the tax it was billed.',
    'tax_step_4_title' => '4. Month is Finalized',
    'tax_step_4_desc' => 'On the 2nd of each month at 2:00 AM, the finalize-month command locks the previous month\'s daily summaries. This runs on the 2nd (not 1st) to allow observer data from EVE ESI — which can lag 12-24 hours — to settle before locking in final numbers.',
    'tax_step_5_title' => '5. Tax is Calculated',
    'tax_step_5_desc' => 'The calculate-taxes command runs daily at 2:15 AM. Every night it marks bills overdue once their due date is over, but it only works out tax on period boundaries: the 2nd for monthly, the 2nd and 16th for biweekly. The 1-day shift allows late-arriving observer data to be reconciled before tax calculation. It sums daily summaries into a tax record per member (grouped by main character) for the previous completed period. Each record stores the period type, start/end dates, due date, and a triggered_by audit trail.',
    'tax_step_6_title' => '6. Invoice is Generated',
    'tax_step_6_desc' => 'The generate-invoices command runs daily at 2:30 AM and creates invoice records for any unpaid taxes with completed periods. It skips taxes that already have an invoice — safe to run every day.',
    'tax_step_7_title' => '7. Payment Codes are Issued',
    'tax_step_7_desc' => 'Each tax record gets a unique payment code (e.g., TAX-MINC-VX45XUQC). Members pay by sending ISK to the corporation wallet with their code in the transfer reason field. Each period gets its own code.',
    'tax_step_8_title' => '8. Payments are Verified',
    'tax_step_8_desc' => 'The verify-payments command scans corporation wallet journal entries every 6 hours and automatically matches the reason field against issued tax codes. A payment that covers the bill marks it "paid"; one that covers part of it marks it "partial", and the bill keeps asking for what is left.',
    'tax_step_9_title' => '9. Reminders are Sent',
    'tax_step_9_desc' => 'The send-reminders command runs daily at 10:00 AM. It finds unpaid taxes approaching their due date (within the configured reminder window, default 3 days before) or already overdue, and sends one notification per character with their total owed and earliest due date.',

    // Tax Periods
    'tax_periods_title' => 'Tax Calculation Periods',
    'tax_periods_desc' => 'Each tax profile has its own billing period, set under Settings, Tax profiles. An account\'s bills follow the profile of its main character\'s corporation on the first of the month. A change of period starts on the 3rd, after the old period\'s last bills, or on the day from the 3rd to the 15th while the profile has billed none of the month, so no day is billed twice or missed. Two period types are supported:',
    'tax_period_monthly' => 'Monthly — One tax bill per calendar month (1st to last day). Calculated on the 2nd of the following month.',
    'tax_period_biweekly' => 'Biweekly — Two tax bills per month: 1st-14th and 15th-end. Calculated on the 2nd and 16th.',
    // tax_period_weekly removed in v1.0.3. Historical rows with period_type='weekly' still render via MiningTax::formatted_period.
    'tax_periods_charts' => 'Charts always display data monthly regardless of period type. Biweekly periods within the same month are aggregated into one data point.',
    'tax_periods_due_date' => 'Each tax record gets a due date calculated as: period end date + payment deadline days (configurable in settings, default 7 days). For example, a biweekly period ending March 14 would be due March 21. The due date is a whole day: paying on it is on time, and a bill only counts as late once that day is over.',
    'tax_periods_codes' => 'Each period generates its own unique tax code. Biweekly members receive 2 codes per month.',

    // Nightly Pipeline
    'nightly_pipeline_title' => 'Behind the Scenes — Nightly Pipeline',
    'nightly_pipeline_desc' => 'Every night, a chain of automated commands runs in a specific order. Each step depends on the previous one completing first:',
    'pipeline_step_1' => '1:00 AM — update-ledger-prices: Locks in current market prices on mining ledger entries.',
    'pipeline_step_2' => '1:30 AM — update-daily-summaries: Catches any missed mining data (belt mining, late ESI imports), removes character-imported entries from the last 4 days that your Moon Owner Corporation\'s observer data has since recorded in full, and ensures all summaries are current.',
    'pipeline_step_3' => '2:00 AM — finalize-month (2nd only): Locks the previous month\'s summaries as final so they won\'t be regenerated. Runs on the 2nd to allow observer data to settle.',
    'pipeline_step_4' => '2:15 AM — calculate-taxes: Creates tax records for the completed period. Only acts on period boundary days (2nd for monthly, 2nd/16th for biweekly). The 1-day shift allows late observer data to be reconciled first. Every night it also marks bills overdue once their due date is over.',
    'pipeline_step_5' => '2:30 AM — generate-invoices: Creates invoice records for any new unpaid taxes with completed periods.',
    'pipeline_step_6' => '3:00 AM — calculate-monthly-stats (2nd only): Pre-calculates dashboard statistics for the closed month.',
    'pipeline_step_7' => '10:00 AM — send-reminders: Sends payment reminders for taxes approaching or past their due date.',
    'pipeline_other' => 'Additionally, verify-payments runs every 6 hours to match wallet transfers against tax codes, and calculate-monthly-stats --current-month runs every 30 minutes to keep the dashboard current.',

    // Triggered By / Audit Trail
    'triggered_by_title' => 'Audit Trail (Triggered By)',
    'triggered_by_desc' => 'Every tax record logs who or what created it in the "Triggered By" field:',
    'triggered_by_scheduled' => 'Scheduled Task — Created automatically by the nightly calculate-taxes cron job.',
    'triggered_by_manual' => 'Manual: CharacterName — Created by an admin clicking Calculate or Recalculate in the UI.',
    'triggered_by_regenerate' => 'Regenerate: CharacterName. Made by the Regenerate Codes button in earlier versions, which did the same as Recalculate.',

    // Admin Tax Controls
    'admin_controls_title' => 'Admin Tax Management',
    'admin_controls_desc' => 'Administrators have additional controls on the Tax Overview and Tax Details pages:',
    'admin_control_delete' => 'Delete — Remove a tax record entirely. Useful for incorrectly created records. A bill with any payment recorded against it cannot be deleted.',
    'admin_control_mark_paid' => 'Mark as Paid — Manually mark a tax as paid with optional notes (e.g., "Paid via contract"). This also marks any active tax codes as "used" to prevent the wallet verification from double-processing. To let all or part of a bill off, use Waive instead.',
    'admin_control_status' => 'Change Status — Change a tax record\'s status (unpaid, paid, overdue, waived). Changing to "paid" also marks tax codes as used.',

    // Daily Summaries as Source of Truth
    'daily_summaries_explained' => 'Daily Summaries (Source of Truth)',
    'daily_summaries_desc' => 'Daily summaries are the single source of truth for all tax calculations. Each summary stores a JSON breakdown per ore type containing: type ID, ore name, category, moon rarity, quantity, unit price, total value, tax rate, event modifier, effective rate, taxable flag, and estimated tax. When you view "My Taxes", the system reads directly from these summaries rather than recalculating from raw mining data.',
    'daily_summaries_when_generated' => 'Summaries are generated automatically when mining data is processed and when prices are updated. They can also be regenerated on demand using the Recalculate button or the update-daily-summaries command.',
    'daily_summaries_settings' => 'Tax rates in daily summaries always reflect your current settings at the time of generation. If you change a tax rate mid-month, use Recalculate to regenerate all summaries for that month with the new rates.',
    'daily_summaries_reconciliation_title' => 'Observer Data Reconciliation:',
    'daily_summaries_reconciliation_desc' => 'EVE ESI corporation observer data can lag 12-24 hours behind character mining data, so the same moon mining can arrive twice: once from the pilot and once from your refinery, whose report can keep growing after it first arrives. The nightly summary run looks back over the last 4 days, leaving today out, and works each character-imported moon ore entry out again from SeAT\'s full figure for that pilot, ore, day and system. An entry is removed when refineries reported all of it and set to the rest when they reported part of it, and an entry with no report in its system stays as it is, so mining no refinery saw is never taken off. On days from before tax profiles only your Moon Owner Corporation\'s refineries count. Days covered by an issued invoice are left exactly as they are, and affected daily summaries are rebuilt. mining-manager:reconcile-personal-mining does the same on demand, with --days to reach further back and --dry-run to report without writing.',

    // ================================================================
    // Corporation Tax Model
    // ================================================================
    'corp_tax_model_title' => 'Who Is Taxed, and by Which Profile',
    'corp_tax_model_intro' => 'Two things decide who pays what: the Moon Owner Corporation, whose refineries are watched, and the tax profiles, one for each configured corporation plus Global for everyone else.',

    'corp_model_moon_owner_title' => 'Moon Owner Corporation',
    'corp_model_moon_owner_desc' => 'The corporation that owns your refineries and runs the tax program, set under Settings, Setup. Mining at its refineries is what non-members are taxed for and what theft detection watches. Mining SeAT records at other corporations\' refineries is only ever taxed for your own members, and only by a profile that taxes all moon ore.',

    'corp_model_configured_title' => 'Configured Corporations and Their Profiles',
    'corp_model_configured_desc' => 'Each corporation on the Setup list has a tax profile of its own, and the Moon Owner is always on it. Its members are taxed by that profile, at its rates and on its billing period, for mining at your refineries and for their own mining anywhere else. Adding a corporation starts its profile as a copy of the Moon Owner\'s. Everyone in any other corporation is a non-member, taxed by the Global profile.',

    'corp_model_flow_title' => 'How Mining Entries Are Processed',
    'corp_model_flow_desc' => 'Every day of mining is placed by the corporation the pilot was in that day. Here is what happens to each kind of entry:',

    'corp_model_col_situation' => 'Situation',
    'corp_model_col_source' => 'Data Source',
    'corp_model_col_result' => 'Result',

    'corp_model_row1_situation' => 'A member of a configured corporation mines at the Moon Owner\'s refineries',
    'corp_model_row1_source' => 'Observer (Moon Owner)',
    'corp_model_row1_result' => 'Taxed by their corporation\'s profile',

    'corp_model_row2_situation' => 'A non-member mines at the Moon Owner\'s refineries',
    'corp_model_row2_source' => 'Observer (Moon Owner)',
    'corp_model_row2_result' => 'Taxed by the Global profile. At 100% they may not mine there: billed in full and flagged as theft',

    'corp_model_row3_situation' => 'A member mines moon ore away from the Moon Owner\'s refineries',
    'corp_model_row3_source' => 'Another corporation\'s observer, or the character ledger',
    'corp_model_row3_result' => 'Taxed only if their profile taxes all moon ore',

    'corp_model_row4_situation' => 'A member mines ore, ice or gas anywhere',
    'corp_model_row4_source' => 'Character ledger',
    'corp_model_row4_result' => 'Taxed by their corporation\'s profile, for each kind it taxes',

    'corp_model_row5_situation' => 'A non-member mines anywhere else',
    'corp_model_row5_source' => 'Character ledger, or another corporation\'s observer',
    'corp_model_row5_result' => 'Not taxed while any corporation is configured',

    'corp_model_multicorp_title' => 'Multi-Corporation / Alliance Setup',
    'corp_model_multicorp_desc' => 'Configure every corporation you tax, each with its own rates. In an alliance, with Corp A at 10% moon tax and Corp B at 15%, Corp A\'s members pay 10% for mining at the Moon Owner\'s refineries and Corp B\'s members pay 15% on the same moon. One corporation can be billed monthly and another twice a month, and each can have its own payment code prefix.',

    'corp_model_observer_warning' => 'If a SeAT user has a director alt in another corporation, that corporation\'s mining observer data comes into your database too. That is normal SeAT behaviour. Non-members are never taxed for it, and your members only for moon ore, by a profile set to tax all moon ore.',

    // Tax Rates and Categories
    'tax_rates_explained' => 'Tax Rates and Ore Categories',
    'tax_rates_desc' => 'Rates are set per tax profile under Settings, Tax profiles. Each kind of ore has its own rate:',
    'tax_rate_moon_ore' => 'Moon Ore — Separate rates for each rarity tier: R64, R32, R16, R8, R4. Higher rarity typically means higher tax.',
    'tax_rate_regular_ore' => 'Regular Ore — A single rate applied to all non-moon, non-ice, non-gas ores (Veldspar, Scordite, Plagioclase, etc.).',
    'tax_rate_ice' => 'Ice — Applied to all ice mining products.',
    'tax_rate_gas' => 'Gas — Applied to all gas cloud harvesting.',
    'tax_rate_abyssal' => 'Abyssal Ore: Bezdnacine, Rakovene and Talassonite, every grade and compressed form. Nullsec and wormhole border ore, including Ore Prospecting Array escalations. Not taxed by default.',
    'tax_rate_triglavian' => 'Triglavian Ore: mission and site objective ore (Banidine, Augumene, Mercium, Lyavite, Pithix, Green Arisite, Oeryl, Geodite, Polygypsum). None of it can be sold or reprocessed, so this rate never charges anything. Not taxed by default.',

    // Tax Selector
    'tax_selector_explained' => 'What Each Profile Taxes',
    'tax_selector_desc' => 'Each profile chooses what it taxes, on the same page. Moon ore has three choices:',
    'tax_selector_all_moon' => 'All moon ore: the moon ore your members mine anywhere SeAT can see it, at your refineries, at other corporations\' refineries SeAT tracks, and in their own mining ledgers.',
    'tax_selector_corp_moon' => 'Only at your refineries: moon ore mined at the Moon Owner\'s refineries.',
    'tax_selector_no_moon' => 'Not taxed: no moon ore at all.',
    'tax_selector_toggles' => 'Ore, ice, gas, abyssal ore and triglavian ore each have a tick box beside their rate. The Global profile has nothing to set for them while any corporation is configured, since non-members are only taxed for their mining at your refineries.',

    // Non-members and the Global profile
    'guest_mining_explained' => 'Non-Members and the Global Profile',
    'guest_mining_desc' => 'A non-member is anyone whose corporation was not on the Setup list on the day they mined. With corporations configured, the Global profile taxes non-members for their mining at your refineries only, never for their own mining elsewhere. With none configured, Global taxes everyone, for all of their mining.',
    'guest_rates_config' => 'Global\'s moon rates decide what non-members may do. Between 0% and 100% they pay those rates, and a bill they leave unpaid more than Days Overdue Before Theft (Settings, Features) counts as theft. The Tax profiles page says which of these applies.',
    'guest_mining_switch' => 'At 100% for every rarity, only configured corporations may mine your moons. A non-member\'s mining there is billed in full and flagged as theft as soon as it is imported, and paying the bill closes the incident.',
    'guest_zero_rate' => 'At 0%, non-members mine for free. That is a real 0%, not "use the member rate", and theft detection cannot flag anyone who never owes anything.',
    'guest_detection' => 'Each day of mining is placed by the corporation the pilot was in that day, from SeAT\'s corporation history, so someone who joins or leaves is taxed as a member for the days they were one. Tax Overview counts each bill with the profile that made it, so a member who leaves keeps their member bills on the members\' side.',

    // Event Tax Modifiers
    'event_modifiers_explained' => 'Mining Event Tax Modifiers',
    'event_modifiers_desc' => 'Mining events can include a tax modifier that adjusts the effective tax rate for participants:',
    'event_modifier_range' => 'Modifiers range from -100 (tax-free) to +100 (double tax). A modifier of -50 means participants pay half the normal tax rate.',
    'event_modifier_calc' => 'The effective rate is calculated as: base_rate * (1 + modifier/100). For example, a 26% R64 rate with a -50 modifier becomes 13%.',
    'event_modifier_overlap' => 'When multiple events overlap for the same character on the same date, the most beneficial modifier (lowest value) is used.',
    'event_modifier_daily' => 'Event modifiers are stored in daily summaries, so they are visible in the ore breakdown on the My Taxes page.',

    // Payment Methods
    'payment_methods' => 'Payment Methods',
    'wallet_method_title' => 'Wallet Transfer Method',
    'wallet_method_desc' => 'Members send ISK directly to the corporation wallet:',
    'wallet_step_1' => 'Go to your "My Taxes" page to see your tax code and amount owed',
    'wallet_step_2' => 'In EVE, right-click the corporation\'s name and choose "Give Money"',
    'wallet_step_3' => 'Enter the tax amount and paste your tax code into the "Reason" field',
    'wallet_step_4' => 'The system will automatically verify your payment within 6 hours when the verify-payments command runs',
    'tax_warning' => 'Always include your tax code in the reason field! Without it, payments cannot be automatically matched and must be manually processed by a director.',

    // Wallet Verification
    'wallet_verification' => 'Wallet Verification',
    'wallet_verification_desc' => 'The Wallet Verification page shows corporation donations and their matching status. Access is permission-based:',
    'wallet_verification_member' => 'Members can only see their own wallet transfers and personal payment stats.',
    'wallet_verification_director' => 'Directors and admins see all corporation donations, can verify payments, sync wallets, auto-match tax codes, assign payments to invoices by hand, and manually record payments.',

    // Assigning a payment by hand
    'assign_payment' => 'Assigning a Payment That Has No Tax Code',
    'assign_payment_desc' => 'Automatic matching depends entirely on the member typing their tax code into the transfer reason field. When they forget, the transfer arrives, nothing can identify it, and it sits on the Wallet Verification page marked "No tax code". Neither Verify nor Auto-Match can help, because both work by reading the code that is not there.',
    'assign_payment_how' => 'Use the Assign to invoice button on that row. It opens a panel showing who paid and how much, alongside the open invoices belonging to that player. Alts are included when the accept-alts setting is on. Pick the invoice the money was meant for and confirm.',
    'assign_payment_what_happens' => 'What happens next:',
    'assign_payment_effect_1' => 'The payment is credited to the invoice you picked, and the invoice becomes Partial or Paid depending on whether it covers the balance.',
    'assign_payment_effect_2' => 'Any remainder rolls onto the next-oldest unpaid invoice for that player, then the one after that, until the money runs out. Turn off Roll leftover payment onto the next unpaid invoice in Settings if you would rather it stopped at the first one.',
    'assign_payment_effect_3' => 'Whatever is still left once they have no open invoices is held as credit against that character and comes off their next invoice automatically. Held credit is listed on the Wallet Verification page.',
    'assign_payment_effect_4' => 'The transfer is claimed, so it disappears from the pending list and can never be credited twice.',
    'assign_payment_effect_5' => 'A payment record is written against every invoice it touched. The invoice detail page shows the full list under Payments received.',
    'assign_payment_undo' => 'Undo assignment, beside a payment assigned by hand in Wallet Transactions with the list switched to All, takes it off again and puts it back on the pending list, for directors and admins. A bill it had closed opens again with its payment code live. Credit the member has already spent can\'t be undone.',
    'new_badge' => 'NEW in v3.0.1',
    'assign_payment_vs_mark_paid' => 'Assign to invoice versus Mark as Paid: Mark as Paid settles the invoice but has no connection to the ISK that arrived, so the transfer keeps sitting in the pending queue and you have to dismiss it separately. Assign to invoice ties the two together. Use Mark as Paid for payments that never went through the wallet at all, such as a contract. To let all or part of a bill off, use Waive.',

    // Verification cutover
    'verification_cutover' => 'The Verification Cutover',
    'verification_cutover_desc' => 'When the payment allocation ledger was added, a cutover timestamp was recorded. Automatic matching only considers wallet transfers dated after it. Everything before is left exactly as it was, and is never re-examined or corrected.',
    'verification_cutover_why' => 'This exists because the old matching pipeline kept no record of which transfers had already been credited, only the most recent one per invoice. Re-running matching across that history would risk crediting old transfers a second time. The cutover draws a clean line: from that point on, every payment is claimed and reconcilable, and the past is left alone.',
    'verification_cutover_manual' => 'A transfer from before the cutover can still be assigned to an invoice by hand. The guard only applies to automatic matching.',

    // Calculation Buttons
    'calculation_methods' => 'Calculate Taxes Page — Buttons',
    'calculation_methods_desc' => 'Taxes are calculated for you on schedule. This page is for doing it by hand, and none of its buttons changes an invoice that has gone out: once an invoice has a payment code, money against it, or reads as paid, its total stays as it is.',
    'calc_calculate' => 'Calculate: creates tax records for each period in the selected month from the daily summaries, skipping any period that already has them. Each new record gets its payment code straight away. With biweekly periods it makes one record per period.',
    'calc_recalculate' => 'Recalculate: first rebuilds the daily summaries for the month from the ledger, using your current tax rates for days that are not yet invoiced, then recalculates every invoice that has not gone out and creates any that are missing. Use it after changing tax rates. It does not re-price mining: ledger values come from the imports and the nightly price update.',
    'calc_assign_codes' => 'Assign Codes: gives a payment code to any unpaid or overdue record for the month that has none. Records normally get their code when they are created, so this is a fallback for older records, or one whose code could not be made at the time.',
    'calc_refresh_tracking' => 'Refresh Tracking: reloads the live tracking figures on the page. It changes nothing, and it also runs by itself every five minutes.',

    // Exemptions and Minimum Tax
    'exemptions_explained' => 'Exemptions and Minimum Tax',
    'exemptions_desc' => 'Two thresholds control small tax amounts. They are evaluated in order during tax calculation:',
    'exemption_threshold' => 'Exemption Threshold',
    'exemption_threshold_desc' => 'If an account\'s total calculated tax for the period, a main and its alts added together, is below this amount, it is exempt from tax entirely and no invoice is generated. This is useful for encouraging new players to try mining without being charged for very small amounts. Tick Do not bill an account whose tax is below the exemption threshold, under Settings, Billing, to use it. Default: 1,000,000 ISK, off until switched on.',
    'minimum_tax' => 'Minimum Tax Amount',
    'minimum_tax_desc' => 'If an account\'s tax is above the exemption threshold but below the minimum tax amount, the system applies one of two behaviors (Below the minimum, under Settings, Billing):',
    'minimum_tax_behavior_exempt' => 'No tax (default) — The tax is treated as zero and no invoice is generated. The miner is not charged.',
    'minimum_tax_behavior_enforce' => 'Enforce minimum — The tax is raised to the minimum amount. The miner receives an invoice for the minimum regardless of their actual mining value.',
    'minimum_tax_default' => 'Default: 1,000,000 ISK with "No tax" behavior. Set the amount to 0 to disable minimum tax entirely.',
    'exemption_flow_title' => 'How It Works (Evaluation Order)',
    'exemption_flow_step1' => 'Add up the tax on everything the account mined in the period, the main and its alts together.',
    'exemption_flow_step2' => 'Check Exemption Threshold: If tax < exemption threshold → No tax (exempt). Stop.',
    'exemption_flow_step3' => 'Check Minimum Tax: If tax < minimum amount → Apply the configured behavior (no tax or enforce minimum).',
    'exemption_flow_step4' => 'Otherwise: Use the calculated tax amount as-is.',
    'exemption_example_title' => 'Example',
    'exemption_example' => 'Exemption threshold: 100,000 ISK. Minimum tax: 1,000,000 ISK. Behavior: "No tax".',
    'exemption_example_1' => 'Miner A: 50,000 ISK tax → Below exemption → No tax (exempt)',
    'exemption_example_2' => 'Miner B: 500,000 ISK tax → Above exemption, below minimum → No tax (ignored)',
    'exemption_example_3' => 'Miner C: 2,000,000 ISK tax → Above minimum → Taxed 2,000,000 ISK',
    'exemption_example_enforce' => 'If behavior was "Enforce minimum" instead: Miner B would be taxed 1,000,000 ISK (raised to minimum).',
    'exemption_note' => 'These thresholds apply to the combined total for all alt characters grouped under the same main character. They are checked after alt grouping, not per-alt.',

    // Tax Codes
    'tax_codes' => 'Tax Codes Explained',
    'tax_codes_desc' => 'Each member receives a unique tax code for each tax period. The code includes a configurable prefix followed by a random alphanumeric string.',
    'tax_codes_usage' => 'Your tax code looks like this:',
    'tax_code_example' => 'TAX-MINC-VX45XUQC (prefix "TAX-MINC-" + unique code)',
    'tax_code_prefix_note' => 'Each tax profile has its own payment code prefix, set under Settings, Tax profiles, and a code is made with the prefix of the profile its bill follows. The EVE transfer reason field has a 40-character limit, so keep the prefix short.',
    'tax_code_length_title' => 'Code Length',
    'tax_code_length_desc' => 'The code length (excluding the prefix) is set under Settings, Billing, Payment codes. Available options are 6, 8, 10, or 12 characters. The default is 8. Longer codes reduce the chance of accidental collisions but take more space in the EVE transfer reason field.',
    'tax_code_length_change_title' => 'Changing Code Length',
    'tax_code_length_change_desc' => 'You can safely change the code length at any time. New tax codes will be generated with the new length, while existing unpaid tax codes with the old length will continue to match correctly. The system automatically detects all active code lengths and tries each when matching wallet transactions. Once all old-length codes are paid or expired, only the new length is used.',
    'tax_code_matching_title' => 'How Payment Matching Works',
    'tax_code_matching_desc' => 'When a player sends ISK with a tax code in the transfer reason, the system automatically matches it. Matching is case-insensitive (TAX-abcd1234 and TAX-ABCD1234 both work). The system checks the configured wallet division plus the master wallet (Division 1) as a backup. Only "Player Donation" transaction types are matched. Partial payments are supported: if a player sends less than the full amount, the payment is recorded and the status changes to "Partial" until the remaining balance is covered.',

    // Accumulated Mode
    'accumulated_mode' => 'Accumulated Mode (Alt Grouping)',
    'accumulated_mode_desc' => 'Mining Manager automatically groups all alt characters under a single main character for tax calculation. This uses SeAT\'s refresh token and user affiliation system to determine which characters belong to the same player. Tax is calculated on the combined total of all characters in the group, and the main character receives the tax invoice. The "Calculate Taxes" page shows grouped totals per main character. Characters not linked to a SeAT user account are taxed individually.',

    // Mining Events
    'mining_events_guide' => 'Mining Events Guide',
    'events_intro' => 'A mining event changes the tax on the mining it counts: a discount for an op, a tax-free moon chunk, or a surcharge. It counts the mining that meets its rules, for the people it is for.',
    'creating_events' => 'Creating an Event',
    'event_create_step_1' => 'Go to Events, Create Event, or press Make an Event on an extraction\'s page to start one on its chunk.',
    'event_create_step_2' => 'Pick the type, which decides the ore it counts. A moon event is set in whole EVE days, a belt, ice or gas event in hours.',
    'event_create_step_3' => 'Say where: anywhere, a system, a constellation or a region, or for a moon event, tick the refineries whose chunks count.',
    'event_create_step_4' => 'Say who: everyone, the members of your corporations, or one corporation, and whether everyone who mines within the rules gets the rate or only those who sign up.',
    'event_create_step_5' => 'Set the tax modifier and save. The event starts and ends by itself.',
    'participating_events' => 'Taking Part',
    'participating_desc' => 'How a pilot takes part depends on the event:',
    'participate_step_1' => 'On an event for everyone who mines within its rules, just mine. The event adds you, and signing up still shows the organisers you are coming.',
    'participate_step_2' => 'On an event for those who sign up, press Sign Up on its page first. It covers every character on your account, and your mining counts from when you sign up: moon mining from that day, other mining from that moment.',
    'participate_step_3' => 'Sign-ups stay open until the event ends. The event page lists everyone by account, with the discount each one got.',
    'event_who_sets_up' => 'Who Sets Up Events',
    'event_who_directors' => 'Directors and admins can set up any event, at any time, including one for days that have passed, and never need approval.',
    'event_who_managers' => 'Moon managers can set up events that start far enough ahead (24 hours by default) and never one that raises tax. They can change or cancel their own event until it starts.',
    'event_who_approval' => 'Under Settings, Events, you choose which of their events wait for a director: by default only a tax-free one. A waiting event is not announced and counts nothing. A director approves or declines it on its page, a decline with a reason; if nobody approves it before it starts, it does not run. A change to an approved event\'s rules that the setting covers sends it back to wait.',
    'event_past_title' => 'Events for Days That Have Passed',
    'event_past_limit' => 'Only directors and admins can set one up, and only back to the first day not billed yet: a day on an issued bill keeps what it was billed.',
    'event_past_hold' => 'It needs a reason, counts everyone who mined within its rules, and is held before it applies (an hour by default). Meanwhile its page shows what it will count, and it can be changed or deleted.',
    'event_past_apply' => 'When the hold ends, its discount goes on those days, Event Completed goes out with its figures, and it locks. The hold always ends before the bill run that could bill its days.',
    'event_history_title' => 'History and Locks',
    'event_history_desc' => 'Every event keeps a history on its page: who set it up, changed, approved, declined, cancelled, brought back or deleted it, when, what changed and why. Cancelling needs a reason, and so does changing an event that has started. Cancel and Bring Back are on the event\'s page.',
    'event_lock_desc' => 'An event locks once its figures are final: when an event for past days applies, when its final results go out four days after it ends, or when all of its days are on issued bills. A locked event can no longer be changed; an admin can still cancel it, with a reason.',
    'event_review_desc' => 'Messages for the directors go to webhooks with Event Review ticked: events waiting for approval, past events held before they apply, and what was decided about them. Never by EVE mail.',
    'bonus_tip' => 'How the rate works',
    'event_bonus_desc' => 'The tax modifier changes the tax on the mining the event counts: -50% halves it, -100% makes it free. The rest of a day\'s mining pays the normal rate, and when two events count the same mining, the better rate wins.',

    // Moon Mining
    'moon_mining_guide' => 'Moon Mining Guide',
    'moon_intro' => 'Moon mining features help you track extractions, analyze moon compositions, and calculate potential value from your Athanors and Tataras.',
    'moon_tracking' => 'Tracking Moon Extractions',
    'moon_tracking_desc' => 'The system automatically tracks all moon extraction activities from your structures. View extraction history, active extractions, completion progress, and structure names.',
    'moon_compositions' => 'Moon Compositions',
    'moon_compositions_desc' => 'A moon\'s ore comes from its scan in SeAT\'s Moons Reporter: the percentages, the rarity (R4 to R64) and an estimated value at current market prices. A moon nobody has scanned is still valued, from the game\'s own extraction notices, once the first one is in. Its extraction page says so in an amber banner, and the simulator, Find Moons and the quality ratings cannot see it until it is scanned. Moon Scan Missing, in the Plugin Health group on the webhook form, lists the moons your refineries drill that need a scan.',
    'extraction_notifications' => 'Extraction Notifications',
    'extraction_notifications_desc' => 'Moon Chunk Ready fires once, within about a minute of the chunk arriving, when it can be fractured with the laser. Its master switch and role ping are on its card under Settings, Notifications, and each webhook decides whether it gets it.',
    'moon_value' => 'Moon Value Calculator',
    'moon_value_desc' => 'The Extraction Simulator, in the Moon Planner section, estimates what a scanned moon yields over an extraction, as ore and as refined value, from the price cache. See Extraction Simulator and Find Moons below.',

    // Moon Extraction Lifecycle
    'moon_lifecycle' => 'Moon Extraction Lifecycle',
    'moon_lifecycle_intro' => 'Understanding the moon extraction lifecycle helps you track moon mining operations effectively.',
    'moon_status_extracting' => 'Extracting',
    'moon_status_extracting_desc' => 'The moon drill beam is active, forming a chunk. Duration depends on extraction settings (typically 6-56 days).',
    'moon_status_ready' => 'Ready',
    'moon_status_ready_desc' => 'The chunk has fractured and an asteroid belt is available for mining. It can be mined for 48 hours after fracture, or 72 / 96 hours when the refinery has a Moon Drilling Stability or Proficiency rig.',
    'moon_status_unstable' => 'Unstable',
    'moon_status_unstable_desc' => 'The last 2 hours of the belt\'s life, after its mining window: 48 to 50 hours after fracture, later with a moon rig. Mining should be prioritized.',
    'moon_status_expired' => 'Expired',
    'moon_status_expired_desc' => 'Belt has despawned. No further mining possible until next extraction cycle.',

    // Moon Classification
    'moon_classification' => 'Moon Classification',
    'moon_classification_desc' => 'Moons are classified by their highest rarity ore:',
    'moon_r64' => 'R64 - Contains extremely rare ores (Loparite, Monazite, Xenotime, Ytterbite)',
    'moon_r32' => 'R32 - Contains rare ores (Carnotite, Cinnabar, Pollucite, Zircon)',
    'moon_r16' => 'R16 - Contains uncommon ores (Chromite, Otavite, Sperrylite, Vanadinite)',
    'moon_r8' => 'R8 - Contains common ores (Cobaltite, Euxenite, Scheelite, Titanite)',
    'moon_r4' => 'R4 - Contains basic ores (Bitumite, Coesite, Sylvite, Zeolites)',
    'moon_quality' => 'Moon Quality Rating',
    'moon_quality_desc' => 'The Extraction Simulator and Find Moons rate a moon against every scanned moon of the same class (its rarest ore) by its value over 28 days, so a strong R4 moon can rate well. A class needs at least five scanned moons before its moons are rated.',
    'moon_quality_exceptional' => 'Exceptional - the top 10% of its class',
    'moon_quality_excellent' => 'Excellent - the top 25% of its class',
    'moon_quality_good' => 'Good - the top half of its class',
    'moon_quality_average' => 'Average - the top 75% of its class',
    'moon_quality_poor' => 'Poor - the bottom quarter of its class',

    // Jackpot Detection
    'jackpot_title' => 'Jackpot Detection & Reporting',
    'jackpot_intro' => 'Jackpot extractions contain +100% yield variant ores (e.g., Shining Monazite, Glowing Carnotite). These are significantly more valuable than normal extractions. EVE Online\'s ESI API does not provide jackpot information directly, so the plugin detects jackpots through two methods:',
    'jackpot_auto_title' => 'Automatic Detection',
    'jackpot_auto_desc' => 'A scheduled command (mining-manager:detect-jackpots) runs daily at 6:05 AM. It scans the mining ledger for jackpot ore type IDs mined within each extraction\'s time window and solar system. When jackpot ores are found, the extraction is automatically marked as a verified jackpot and a webhook notification is sent. This method requires someone to have actually mined the jackpot ores first.',
    'jackpot_manual_title' => 'Manual Reporting',
    'jackpot_manual_desc' => 'Any member can report a jackpot by clicking the "Report Jackpot" button on an extraction that has arrived (status: Ready or Unstable). The button appears on the extraction detail page. When reported, a webhook notification is sent immediately with the reporter\'s name. The report is initially unverified and will be confirmed automatically when mining data arrives.',
    'jackpot_verification_title' => 'Verification Status',
    'jackpot_verification_desc' => 'Every jackpot has a verification status that indicates how confident the system is in the detection:',
    'jackpot_status_verified' => 'Verified',
    'jackpot_status_verified_desc' => 'Jackpot ores have been confirmed in the mining ledger data. This happens automatically for auto-detected jackpots, and when the daily scan confirms a manual report.',
    'jackpot_status_awaiting' => 'Awaiting Verification',
    'jackpot_status_awaiting_desc' => 'A member reported this jackpot manually, but no mining data has been processed yet to confirm it. The daily detect-jackpots command will verify it when observer data arrives.',
    'jackpot_status_unverified' => 'Unverified',
    'jackpot_status_unverified_desc' => 'The extraction expired and the daily scan found no jackpot ores in the mining data. This could mean the report was incorrect, or that no one mined the jackpot ores before the belt decayed.',
    'jackpot_note_title' => 'Note',
    'jackpot_note_desc' => 'Jackpot detection relies entirely on mining ledger data since ESI does not report jackpot status. If a jackpot chunk arrives but nobody mines the +100% ores before it decays, automatic detection cannot confirm it. Manual reporting allows fleet members to flag jackpots immediately when they see them in the belt.',

    // Theft Detection
    'theft_detection_guide' => 'Theft Detection Guide',
    'theft_detection_intro' => 'Theft detection watches the moon ore mined at the Moon Owner Corporation\'s refineries by non-members, characters outside every configured corporation. Members are never flagged: their overdue bills are for the reminders and the outstanding digest.',
    'how_theft_detection_works' => 'How It Works',
    'theft_step_1' => 'Every night the scan reads the mining ledger for moon ore mined at the moon owner\'s refineries by non-members. A character not placed in any corporation yet is left out until the lookup places them. While non-members may not mine, the same check also runs after each refinery import.',
    'theft_step_2' => 'That mining is theft when a bill on the player\'s account (the main and alts, or the character alone if SeAT does not know it) is more than Days Overdue Before Theft past its due date and still unpaid, or at once when the Global profile\'s moon rates are 100%, which means non-members may not mine. Days Overdue Before Theft is under Settings, Features, and the rates under Settings, Tax profiles.',
    'theft_step_3' => 'Each player has one incident open at a time, named after the character caught mining. Every night the previous day\'s mining is added to it, and the 6-hourly check sends an Active Theft alert when they mine again.',
    'theft_step_4' => 'An incident comes off the list once nothing on the player\'s account is overdue. One raised while non-members may not mine closes once all the mining in it has been billed and paid.',
    'theft_commands' => 'Theft Detection Commands',
    'theft_detect_desc' => 'Adds the previous day\'s mining to open incidents, takes players with nothing overdue off the list, and opens incidents for new theft. Runs daily.',
    'theft_monitor_desc' => 'Sends an Active Theft alert when a player on the list mines again. Runs every 6 hours.',
    'theft_dry_run' => 'detect-theft has no dry run: every run records what it finds as incidents. To check a character without recording anything, use the Theft Detection tab on the Diagnostic page.',
    'theft_note' => 'Theft detection relies on ESI mining observer data, so only the moon owner\'s refineries are watched, the same ones tax covers. It runs only while Moon Tracking is switched on.',

    // Analytics & Reports
    'analytics_reports_guide' => 'Analytics & Reports Guide',
    'analytics_intro' => 'The analytics section provides comprehensive insights into your corporation\'s mining performance with interactive charts and detailed breakdowns. Miners are counted as players: a main and their alts count once, as on the Top Miners boards.',
    'available_reports' => 'Available Reports',
    'report_monthly' => 'Monthly Mining Report',
    'report_monthly_desc' => 'Complete breakdown of mining activity, taxes collected, and top performers for each month.',
    'report_member' => 'Member Activity Report',
    'report_member_desc' => 'Individual member performance, mining history, and trends.',
    'report_event' => 'Event Performance Report',
    'report_event_desc' => 'Analysis of mining event participation and effectiveness.',
    'report_moon' => 'Moon Extraction Report',
    'report_moon_desc' => 'Moon mining statistics, extraction values, and composition analysis.',
    'report_comparison' => 'Comparative Analysis',
    'report_comparison_desc' => 'Compare time periods, members, or ore types side-by-side.',

    // Moon Analytics
    'moon_analytics' => 'Moon Analytics',
    'moon_analytics_desc' => 'Detailed analytics for moon mining operations:',
    'moon_analytics_utilization' => 'Moon Utilization - Track how much of each extraction pool is actually mined, with structure names and completion percentages.',
    'moon_analytics_pool_vs_mined' => 'Pool vs Mined - Compare what was available in each extraction against what was actually mined, broken down by ore type.',
    'moon_analytics_per_extraction' => 'Per-Extraction Analysis - Detailed view of individual extractions showing pool composition, mining activity, unique miners, and ISK values.',
    'moon_analytics_rigs' => 'Moon Rigs - A cog marks refineries with moon rigs fitted now, and the chunks that were pulled with them. Hover it to see which rigs and what they did to each chunk.',
    'moon_analytics_popularity' => 'Ore Popularity - Track which ores are most frequently mined across all moon extractions.',
    'moon_analytics_by_timezone' => 'By Timezone - What the real chunks were worth per timezone and how much of each was mined, by month, week or blueprint cycle, and per refinery the real days between arrivals, the days its drill sat idle and ISK per day over them. A refinery counts once it has had two arrivals.',

    'exporting_data' => 'Exporting Data',
    'exporting_desc' => 'Reports can be exported for further analysis or sharing with your leadership team.',

    // Settings
    'settings_guide' => 'Settings Configuration Guide',
    'settings_intro' => 'Settings hold what applies to the whole install, and the tax profiles: one for each configured corporation, and Global for everyone else. Admin permission is required to change them.',
    'settings_tabs' => 'Settings Pages',
    'settings_setup' => 'Setup',
    'settings_setup_desc' => 'The Moon Owner Corporation, the one that owns your refineries and runs the tax program, and the list of configured corporations. Adding one gives it a tax profile copied from the Moon Owner\'s. Removing one makes its members non-members from the next day, while their bills for that month still follow its profile, so the month is billed on one period.',
    'settings_profiles' => 'Tax profiles',
    'settings_profiles_desc' => 'Every profile side by side, Global first: how often its bills go out, the prefix on its payment codes, what it taxes and at which rate. Above the Global column, a line says what its moon rates mean for non-members. A new billing period starts on the 3rd, once the old one\'s last bills have gone out. From the 3rd to the 15th, a profile that has billed none of the month yet can change on the day: tick Change billing periods today.',
    'settings_billing' => 'Billing',
    'settings_billing_desc' => 'For the whole install: the exemption threshold and minimum tax, days to pay, the wallet delay allowance, when a part-paid bill counts as overdue, reminders, and how payment codes are made.',
    'settings_payments' => 'Payments',
    'settings_payments_desc' => 'The wallet division payments arrive in, the match tolerance, whether a match applies at once, whether a player\'s characters count as one account, what happens to money beyond a bill, and the upfront payment and refund keywords.',

    'settings_events' => 'Events',
    'settings_events_desc' => 'How long an event for days that have passed is held before it applies, whether moon managers may set up events, how far ahead, and which of theirs wait for a director.',

    // Global Settings
    'settings_planner' => 'Moon Planner',
    'settings_planner_desc' => 'How the Moon Extraction Planner spaces pulls: the minimum gap between moons and the time between pulls on one refinery. Also when Moon Not Rescheduled and Moons Need Planning go out, and how many pulls each refinery should have planned. Every rule warns rather than blocks.',
    'settings_pricing' => 'Pricing',
    'settings_pricing_desc' => 'Price provider (SeAT / Janice / Fuzzwork / Manager Core), price type (sell, buy, or average), refining efficiency for mineral price valuation, and cache duration. When Manager Core is the provider, the market + price-type lookup is centralized in MC (single source of truth) — the panel becomes a read-only status readout plus a "Configure pricing in Manager Core →" deep-link that lands you on MC\'s Pricing Preferences page with Mining Manager\'s row in view. MC routes the lookup through whichever provider is configured per market (Fuzzwork for hubs by default; Goonpraisal for the 7 pre-seeded nullsec markets) so changing your market in MC also switches the upstream silently. <strong>Per-plugin provider override</strong> on MC\'s Pricing Preferences page lets you route Mining Manager specifically through a different provider than the market\'s default (e.g. Janice for Jita tax accuracy) without affecting other plugins reading the same market. Fallback-to-Jita auto-fills any zero-priced types from Jita as a per-item safety net. The fallback price provider (Fuzzwork by default, Janice, Manager Core or none) prices instead when the provider fails outright, for the same market and price type, and the Price Provider Trouble notification says when that happens.',
    'settings_features' => 'Features',
    'settings_features_desc' => 'Switch parts of the plugin on or off: importing personal and refinery mining, the Calculate Taxes tab and tax banner, moon tracking, mining events, analytics, reports, matching wallet payments and sending invoices, along with Allow Data Export, Days Overdue Before Theft, and how long archived moon extractions are kept. Each switch says what it does underneath it.',
    'settings_webhooks' => 'Webhooks',
    'settings_webhooks_desc' => 'Configure webhook integrations for notifications. Set up webhook URLs, choose the type (Discord, Slack, or Custom), and select which notification events each webhook should receive.',
    'settings_notifications' => 'Notifications',
    'settings_notifications_desc' => 'Configure notification delivery settings. Each notification type has a card with its master switch and Discord role ping, user pinging for personal tax notifications (requires seat-connector), and the Outstanding Mining Tax card also chooses which corporations its digest covers. The same page holds the Metenox bay threshold, Moon Scan Missing\'s daily reminder, and the Slack channel.',
    'settings_dashboard' => 'Dashboard',
    'settings_dashboard_desc' => 'Choose which corporations the dashboard\'s Top Miners boards include: every corporation, or only the ones you pick. It is one setting for the whole install.',
    'settings_routing_map' => 'Notification Routing Map',
    'settings_routing_map_desc' => 'A read-only view of where each notification goes: which webhooks receive it and which role it pings. It warns about a notification that is switched on but reaches no webhook. Nothing on it can be changed; use the Webhooks and Notifications tabs for that.',
    'settings_maintenance' => 'Maintenance',
    'settings_maintenance_desc' => 'What the move into tax profiles did on this install, which mining-manager:settings-transfer prints as well, clearing the price cache, exporting and importing settings, and resetting them to defaults. A reset keeps the plugin\'s own records, such as cutover dates.',

    // Corporation-Specific Settings

    // System Settings
    'settings_help' => 'Help & Documentation',
    'settings_help_desc' => 'Quick access to this help page from within the settings panel.',

    'settings_warning' => 'Admin Permission Required',
    'settings_warning_desc' => 'Only users with admin permissions can modify settings. Changes affect all members immediately.',

    // Custom Styling
    'custom_styling' => 'Custom Styling',
    'custom_styling_guide' => 'CSS Overrides Guide',
    'custom_styling_intro' => 'Mining Manager uses CSS wrapper classes on every page, allowing you to customize the appearance using SeAT\'s custom CSS feature or your own stylesheets.',
    'css_class_hierarchy' => 'CSS Class Hierarchy',
    'css_class_hierarchy_desc' => 'Every page uses a layered class structure for targeted styling:',
    'css_base_class' => '.mining-manager-wrapper - Present on ALL plugin pages. Use this to style everything globally.',
    'css_tab_class' => '.mining-dashboard - Applied to pages with Dashboard-style tab navigation. Controls tab appearance (font size, active state, rounded corners).',
    'css_page_class' => 'Page-specific classes - Target individual pages for fine-grained overrides.',
    'css_available_pages' => 'Available Page Classes',
    'css_analytics_pages' => 'Analytics: .analytics-page, .analytics-charts-page, .analytics-tables-page, .analytics-compare-page, .analytics-moons-page',
    'css_dashboard_pages' => 'Dashboard: .combined-director-dashboard, .personal-dashboard',
    'css_diagnostic_pages' => 'Diagnostics: .diagnostic-page',
    'css_events_pages' => 'Events: .events-page, .events-active-page, .events-calendar-page, .events-create-page, .events-my-events-page',
    'css_ledger_pages' => 'Ledger: .mining-ledger, .mining-ledger-summary, .mining-ledger-details, .my-mining',
    'css_moon_pages' => 'Moon: .moon-index-page, .moon-active-page, .moon-calendar-page, .moon-compositions-page, .moon-extractions-page, .moon-simulator-page',
    'css_reports_pages' => 'Reports: .reports-page, .reports-generate-page, .reports-export-page, .reports-scheduled-page',
    'css_settings_pages' => 'Settings: .settings-page',
    'css_taxes_pages' => 'Taxes: .taxes-index-page, .taxes-calculate-page, .taxes-codes-page, .taxes-my-taxes-page, .taxes-wallet-page',
    'css_theft_pages' => 'Theft: .theft-detection-wrapper',
    'css_example_title' => 'Example Overrides',
    'css_example_global' => '/* Change tab font size on all pages */',
    'css_example_global_code' => '.mining-dashboard .nav-tabs .nav-link { font-size: 0.85rem; }',
    'css_example_specific' => '/* Change tab font size only on the diagnostic page */',
    'css_example_specific_code' => '.diagnostic-page .nav-tabs .nav-link { font-size: 0.90rem; }',
    'css_example_all' => '/* Add custom background to all plugin pages */',
    'css_example_all_code' => '.mining-manager-wrapper { background-color: #1a1a2e; }',
    'css_where_to_add' => 'Where to Add Custom CSS',
    'css_where_to_add_desc' => 'SeAT auto-loads a global custom stylesheet, custom-layout.css, if it exists (plus custom-layout-mini.css for the sign-in page). On a bare-metal install, place custom-layout.css in SeAT\'s public/ directory (e.g. /var/www/seat/public/custom-layout.css). On SeAT Docker, put it in /opt/seat-docker/custom/ and mount it to /var/www/seat/public/ via docker-compose.override.yml, then bring the stack back up. It is detected automatically — there is no SeAT setting to toggle. Keep your overrides there, never in the plugin files, so they survive plugin updates. Reference: https://eveseat.github.io/docs/styling/',

    // FAQ
    'frequently_asked' => 'Frequently Asked Questions',
    'faq_q1' => 'How often is mining data updated?',
    'faq_a1' => 'Mining ledger data is fetched from ESI and processed every 30 minutes by the scheduled command. Moon extractions update every 2 hours. Fracture notifications are also checked on page load when viewing moon details.',
    'faq_q2' => 'How does alt grouping work for taxes?',
    'faq_a2' => 'Mining Manager uses accumulated mode, which groups all alt characters under the main character (via SeAT\'s refresh token / user affiliation system). Tax is calculated on the combined total.',
    'faq_q3' => 'What happens if someone doesn\'t pay their taxes?',
    'faq_a3' => 'The system tracks payment status and sends reminder notifications daily at 10:00 AM for taxes approaching their due date (configurable reminder window, default 3 days before) or already overdue. Directors can view all outstanding taxes on the Tax Overview page.',
    'faq_q4' => 'Where do I put my tax code when paying?',
    'faq_a4' => 'When you pay the corporation in game (right-click its name and choose "Give Money"), enter your tax code in the "reason" field of the transfer dialog. This is how the system matches your payment.',
    'faq_q5' => 'How are ore prices determined?',
    'faq_a5' => 'Ore prices are fetched from your configured price provider and cached. You can choose between sell, buy, or average prices from your selected market hub region.',
    'faq_q6' => 'Can members see other members\' mining data?',
    'faq_a6' => 'Members with the "member" permission see only their own characters\' data. The "view" permission opens the help page and nothing else. Director and admin permissions grant access to corporation-wide data and management features.',
    'faq_q7' => 'What is a jackpot extraction?',
    'faq_a7' => 'A jackpot chunk is made of the +100% variants of its ores (Shining Monazite rather than Monazite, for example), which reprocess to about twice the minerals, so the chunk is worth about twice as much. ESI does not say which chunks are jackpots, so the plugin finds them in the mining ledger once the ore is mined, or takes a member\'s report from the extraction page.',
    'faq_q8' => 'How does theft detection work?',
    'faq_a8' => 'A non-member mining your moons is put on the theft list when a bill on their account is more than Days Overdue Before Theft past its due date (15 by default), or as soon as their mining is imported when the Global profile\'s moon rates are 100%. Members are never flagged.',
    'faq_q9' => 'How do mining events work?',
    'faq_a9' => 'An event changes the tax on the mining it counts, for the people it is for. A moon event counts whole days at the refineries you pick; a belt, ice or gas event counts the hours you set. Everyone who mines within the rules gets the rate, or only those who sign up.',
    'faq_q10' => 'Is this compatible with other SeAT plugins?',
    'faq_a10' => 'Mining Manager is designed to work alongside other SeAT v5.x plugins. It uses standard SeAT authentication, permissions, and database systems.',
    'faq_q11' => 'Why are taxes calculated on the 2nd instead of the 1st?',
    'faq_a11' => 'EVE ESI corporation mining observer data can lag 12-24 hours behind the actual mining. Tax calculation, monthly finalization, and stats are shifted to the 2nd of the month (2nd/16th for biweekly) to allow this late-arriving data to settle. Additionally, the daily summary update command runs a reconciliation step over the last 4 days, removing character-imported entries that observer data arriving late has since recorded.',
    'faq_q12' => 'Why does some moon ore show 0% tax?',
    'faq_a12' => 'If a profile taxes moon ore only at your refineries, moon ore must have observer data (corporation_id) to be taxed. Character mining ESI data arrives without corporation_id — it only gets linked when corporation observer data arrives (up to 24h later). The daily reconciliation process matches these entries automatically. If you see 0% tax, wait for the next update-daily-summaries run or manually trigger it.',

    'faq_q13' => 'How do I get cross-plugin alerts for fuel critical / shield reinforced / refinery destroyed?',
    'faq_a13' => 'Install both Manager Core (mattfalahe/manager-core) and Structure Manager (mattfalahe/structure-manager). When both plugins are present, the Extraction At Risk and Extraction Lost toggles become available on each webhook under Settings, Webhooks. Structure Manager publishes the threat events; Mining Manager subscribes via Manager Core\'s EventBus and dispatches notifications with attacker info, fuel/timer details, severity-aware embed colors, and a one-click Structure Board deeplink. The toggles auto-disable when either plugin is missing — no operator action needed to handle the standalone case.',

    'faq_q14' => 'What is the Master Test diagnostic and when should I run it?',
    'faq_a14' => 'Master Test is the second tab on the internal Diagnostic page, after Health Checks. The Diagnostic page is admin-only and intentionally NOT in the sidebar — navigate to it manually at /mining-manager/diagnostic. The Master Test runs a one-click read-only smoke chain of 39 checks across schema integrity, settings consistency, cross-plugin integration, pricing, notifications, lifecycle, tax pipeline, and security hardening — typically completing in under 30 seconds. Idempotent (never mutates production data) so you can run it anytime. Recommended after every plugin upgrade, settings change, or when you suspect something\'s broken — it catches stale route caches, missing migrations, broken cross-plugin links, and partial deploys before they cause real-world dispatch failures. Pass/warn/fail/skip results are grouped by category with a "Show only issues" filter for noisy reports.',

    'faq_q15' => 'What does "Apply matched payments as soon as they are found" do?',
    'faq_a15' => 'It is on Settings, Payments. On (the default), a matched payment is applied to its bill as the wallet data arrives, and paid bills show up without anyone doing anything. Off, matches are listed on the Wallet Verification page and wait for someone to confirm them before any bill changes. That suits an install that wants a person to look at each match first. Either way the wallet is still read and every match is recorded, so the same transfer is never counted twice.',

    // Troubleshooting
    'troubleshooting_guide' => 'Troubleshooting Guide',
    'troubleshooting_intro' => 'Having issues? Here are solutions to common problems.',
    'common_issues' => 'Common Issues',

    'issue_1_title' => 'Mining data not showing up',
    'issue_1_desc' => 'If your mining isn\'t being tracked:',
    'issue_1_solution_1' => 'Verify ESI tokens are valid and have the correct scopes (check SeAT settings)',
    'issue_1_solution_2' => 'Wait 30 minutes for the next scheduled ledger processing',
    'issue_1_solution_3' => 'Check that the character is in the correct corporation',
    'issue_1_solution_4' => 'Run php artisan mining-manager:diagnose-character {character_id} to check data',

    'issue_2_title' => 'Prices seem wrong or outdated',
    'issue_2_desc' => 'If ore values look incorrect:',
    'issue_2_solution_1' => 'Check your price provider and market hub in Settings > Pricing',
    'issue_2_solution_2' => 'Run php artisan mining-manager:diagnose-prices to test provider connectivity',
    'issue_2_solution_3' => 'Run php artisan mining-manager:cache-prices to force a price refresh',

    'issue_3_title' => 'Tax payment not being recognized',
    'issue_3_desc' => 'If your payment isn\'t showing as verified:',
    'issue_3_solution_1' => 'Verify you included your tax code in the transfer reason field (not the description)',
    'issue_3_solution_2' => 'Wait for the verify-payments command to run (every 6 hours), or ask a director to check',
    'issue_3_solution_3' => 'Check the Wallet Verification page to see if your payment appears with the correct reason text',

    'issue_4_title' => 'Moon extraction data missing',
    'issue_4_desc' => 'If moon extractions aren\'t showing:',
    'issue_4_solution_1' => 'Ensure the corporation has structure ESI scopes configured',
    'issue_4_solution_2' => 'Run php artisan mining-manager:diagnose-extractions to check extraction data',
    'issue_4_solution_3' => 'Run php artisan mining-manager:update-extractions to force an update',

    'need_help' => 'Still Need Help?',
    'support_message' => 'If you\'re still experiencing issues, please contact your corporation directors or file an issue on the GitHub repository with detailed information about the problem.',

    // Permissions
    'permissions_guide' => 'Permissions Guide',
    'permissions_intro' => 'Mining Manager uses SeAT\'s permission system with four access tiers. All permissions are in the financial division.',
    'available_permissions' => 'Available Permissions',
    'perm_view' => 'mining-manager.view',
    'perm_view_desc' => 'Basic access to the help page only. Grants no access to mining data or management features.',
    'perm_member' => 'mining-manager.member',
    'perm_member_desc' => 'Corp miner access. View personal mining data, tax status, My Mining page, and participate in mining events.',
    'perm_director' => 'mining-manager.director',
    'perm_director_desc' => 'Corp management access. View all member data, analytics, reports, tax management, moon mining, and theft detection.',
    'perm_admin' => 'mining-manager.admin',
    'perm_admin_desc' => 'Full control. Everything in director plus access to settings, diagnostics, manual actions, and system configuration.',
    'setting_permissions' => 'Setting Up Permissions',
    'setting_permissions_desc' => 'Permissions are managed through SeAT\'s standard ACL system. Navigate to SeAT Configuration > Access Control to assign roles and permissions to users. Most corporation members should receive the "member" permission, directors get "director", and only administrators get "admin".',

    // CLI Commands
    'cli_intro' => 'Run commands via SSH from your SeAT installation directory. For Docker installations: docker exec -it seat-docker-front-1 php artisan command-name. For bare-metal: php artisan command-name',
    'cli_scheduled' => 'Scheduled Commands',
    'cli_scheduled_desc' => 'These commands run automatically via Laravel\'s task scheduler. You can also run them manually at any time:',
    'cli_diagnostic' => 'Diagnostic Commands',
    'cli_diagnostic_desc' => 'Use these commands to troubleshoot issues. They do not modify data unless specified:',
    'cli_manual' => 'Common Manual Commands',
    'cli_manual_desc' => 'Frequently used commands with their most useful options:',
    // Initialize Command
    'cli_initialize' => 'First-Time Setup Wizard',
    'cli_initialize_desc' => 'The initialize command is a guided setup wizard designed for first-time installations. It verifies your settings, populates current month data, and optionally backfills historical data. Run this once after installing Mining Manager and configuring your Moon Owner Corporation.',
    'cli_initialize_phase1' => 'Phase 1: Settings Verification',
    'cli_initialize_phase1_desc' => 'Checks that essential settings are configured: Moon Owner Corporation (required), price provider, the rates in every tax profile, and available ESI data. If Moon Owner Corporation is not set, the wizard stops and asks you to set it under Settings, Setup first.',
    'cli_initialize_phase2' => 'Phase 2: Current Month Data',
    'cli_initialize_phase2_desc' => 'Populates all mining data for the current month in the correct order:',
    'cli_initialize_step_prices' => 'Cache market prices from your configured provider',
    'cli_initialize_step_observer' => 'Process corporation observer mining data (last 35 days)',
    'cli_initialize_step_character' => 'Import character mining data from SeAT ESI cache',
    'cli_initialize_step_flags' => 'Backfill ore type classification flags',
    'cli_initialize_step_price_entries' => 'Stamp ISK values on all mining entries',
    'cli_initialize_step_summaries' => 'Generate daily summaries for the current month',
    'cli_initialize_step_extractions' => 'Update moon extraction data from ESI',
    'cli_initialize_step_jackpots' => 'Detect jackpot extractions from mining data',
    'cli_initialize_step_stats' => 'Calculate dashboard statistics',
    'cli_initialize_phase3' => 'Phase 3: Historical Backfill (Optional)',
    'cli_initialize_phase3_desc' => 'Optionally backfill older mining data for reports and analytics. You can choose 3, 6, or 12 months, or all available data. The wizard shows how far back your ESI data goes and lets you decide. Processing time depends on data volume and server performance.',
    'cli_initialize_warning' => 'The initialize command does NOT generate tax records or tax codes. After setup, review your data in the UI first, then use Calculate Taxes when you are ready. Historical data is for display purposes only — past tax calculations use current rates, not the rates that were active at the time.',
    'cli_initialize_options' => 'Options: --skip-checks (skip settings verification), --skip-backfill (skip historical data prompt)',

    'cli_data_management' => 'Data Management Commands',
    'cli_data_management_desc' => 'One-time or maintenance commands for data backfilling and cleanup:',
    'cli_test' => 'Test Commands (Development Only)',
    'cli_test_desc' => 'Commands for generating test data. Only use in development environments — they create fake data:',

    // Schedule Labels
    'schedule_1min' => 'Every minute',
    'schedule_30min' => 'Every 30 min',
    'schedule_2hours' => 'Every 2 hours',
    'schedule_4hours' => 'Every 4 hours',
    'schedule_6hours' => 'Every 6 hours',
    'schedule_daily' => 'Daily',
    'schedule_twice_daily' => 'Twice daily',
    'schedule_monthly' => '2nd of month',
    'schedule_twice_monthly' => '1st & 15th',
    'schedule_daily_smart' => 'Daily (smart)',
    'schedule_manual' => 'Manual',

    // ================================================================
    // Navigation - New Sections
    // ================================================================
    'how_to_pay' => 'How to Pay Taxes',
    'how_to_collect' => 'How to Collect Taxes',
    'webhooks_notifications' => 'Webhooks & Notifications',

    // ================================================================
    // How to Pay Your Taxes (Member Guide)
    // ================================================================
    'how_to_pay_title' => 'How to Pay Your Mining Taxes',
    'how_to_pay_intro' => 'This is a step-by-step guide for corporation members on how the tax system works and how to pay your mining taxes. If you mine on corporation moons, you owe tax on what you mine. Here is exactly what happens and what you need to do.',

    'pay_timeline_title' => 'What Happens (Timeline)',
    'pay_step_1' => 'You mine ore on a corporation moon (or anywhere, depending on corp settings). The system automatically tracks what you mine via ESI data — you do not need to report anything.',
    'pay_step_2' => 'Every day, the system calculates the value of what you mined and how much tax you owe based on the ore type and corporation tax rates. This is stored as a daily summary.',
    'pay_step_3' => 'At the end of the tax period (monthly or biweekly, depending on your corp settings), all your daily totals are added up into one tax bill.',
    'pay_step_4' => 'You receive a notification (Discord or Slack depending on corp setup) with your tax amount and a link to the Tax page.',
    'pay_step_5' => 'Go to Mining Manager > My Taxes to see your bill. You will see what is left to pay, the due date and how many days you have, and your unique tax code (e.g. TAX-A1B2C3). While you owe anything, a banner at the top of the Mining Dashboard says how much and when it is due.',
    'pay_step_6' => 'Pay your corporation in game (right-click its name and choose "Give Money") with your tax code in the "reason" field. That is how the system matches your payment to your bill.',
    'pay_step_7' => 'The system automatically scans wallet transactions every 6 hours. Once it finds your payment with the matching tax code, your status changes to "Paid". Done!',

    'pay_ingame_title' => 'How to Send Payment In-Game',
    'pay_ingame_step_1' => 'In EVE Online, right-click your corporation\'s name and choose "Give Money". "Give ISK" in your own wallet can\'t send to a corporation.',
    'pay_ingame_step_4' => 'Enter the amount shown in the payment steps on My Taxes, or part of it if you are paying in instalments. After a part payment it shows only what is left. The cents can be left off: anything within 1 ISK of the bill counts as paid.',
    'pay_ingame_step_5' => 'In the "Reason" field, paste your tax code exactly as shown (e.g. TAX-A1B2C3). This is the most important step — without the code, the system cannot match your payment.',

    'pay_reason_warning' => 'The tax code MUST be in the "Reason" field of the wallet transfer, not the description or anywhere else. If you forget the code or type it wrong, your payment will not be automatically matched and a director will need to manually verify it.',

    'pay_partial_title' => 'Can I Pay in Installments?',
    'pay_partial_desc' => 'Yes. You can split your payment into several transfers using the same tax code each time. For example, if you owe 100M ISK, you can send 50M now and 50M later, both with the same tax code. Your status shows Partial until the full amount is in, then Paid. My Taxes keeps the payment steps and your tax code on screen until then, and asks only for what is left.',

    'pay_verification_title' => 'How Do I Know My Payment Went Through?',
    'pay_verification_desc' => 'Go to Mining Manager > My Taxes. Your tax status will update automatically: "Unpaid" means no payment detected yet, "Partial" means some amount received but not the full bill, "Paid" means you are all clear. The banner on the Mining Dashboard goes once the bill is paid in full. The Wallet Verification page also shows your payment history. Payments are scanned every 6 hours, so it may take up to 6 hours for your status to update.',

    'pay_tip' => 'If you have alt characters linked to your SeAT account, all their mining is combined into one tax bill under your main character. You only need to pay once for all your alts.',

    // ================================================================
    // How to Collect Taxes (Director Guide)
    // ================================================================
    'how_to_collect_title' => 'How to Collect Mining Taxes (Director Guide)',
    'how_to_collect_intro' => 'This guide walks directors through the entire tax collection process — from initial setup to verifying payments and handling issues.',

    'collect_setup_title' => 'One-Time Setup',
    'collect_setup_desc' => 'Before taxes can be collected, an admin needs to configure these settings:',
    'collect_setup_step_1' => 'Settings, Setup: pick the Moon Owner Corporation and add every corporation whose members you tax.',
    'collect_setup_step_2' => 'Settings, Tax profiles: give each profile its billing period, code prefix and rates, and choose what it taxes. Settings, Billing and Payments: due dates, reminders, the wallet division and how payments are matched. Settings, Pricing: the price provider and market, which decide what ore is worth.',
    'collect_setup_step_3' => 'Settings > Webhooks — Create webhook(s) for Discord/Slack notifications. Enable the tax-related toggles (Tax Generated, New Invoices Announcement, Tax Reminder, Tax Invoice, Tax Overdue) so members get notified, and Outstanding Mining Tax on a directors\' channel for the weekly list of who still owes.',
    'collect_setup_step_4' => 'Settings, Features: make sure Match Wallet Payments and Send Invoices are on.',

    'collect_timeline_title' => 'The Tax Collection Timeline',
    'collect_timeline_desc' => 'Here is what happens each month (or period), step by step:',
    'collect_step_1' => 'Mining data flows in automatically via ESI. The system processes it every 30 minutes and updates daily summaries with current prices and tax rates.',
    'collect_step_2' => 'On the 2nd of the month (or period boundary), the system automatically calculates taxes for the previous period. It sums up each character\'s daily summaries, groups alts under their main character, and creates tax bills.',
    'collect_step_3' => 'Tax codes are automatically generated and assigned to each bill. These unique codes (e.g. TAX-A1B2C3) are how members identify their payments.',
    'collect_step_4' => 'Notifications go out — members receive their tax bill amount, due date, and a link to the tax page. Check the Tax Overview page to see all generated bills.',
    'collect_step_5' => 'Members pay by sending ISK to the corp wallet with their tax code in the "Reason" field.',
    'collect_step_6' => 'Every 6 hours, the verify-payments command scans the corporation wallet journal and auto-matches payments using tax codes. Matched payments update the bill status.',
    'collect_step_7' => 'Daily at 10:00 AM, the send-reminders command checks for unpaid taxes approaching their due date and sends reminder notifications to those members.',
    'collect_step_8' => 'Once the due date is over, an unpaid bill is marked "Overdue" (later if the Wallet delay allowance under Settings, Billing is set above its default 24 hours, to give a payment made late on the due date time to reach SeAT). You can view all overdue taxes on the Tax Overview page and take action.',

    'collect_reminders_title' => 'Sending Reminders',
    'collect_reminders_desc' => 'There are three ways to remind members about unpaid taxes:',
    'collect_reminder_auto' => 'Automatic — The send-reminders command runs daily at 10:00 AM and notifies members with taxes due within the configured reminder window (default: 3 days before due date) or already overdue.',
    'collect_reminder_individual' => 'Individual — On the Tax Overview page, click the bell icon next to any unpaid tax to send a reminder to that specific member.',
    'collect_reminder_bulk' => 'Bulk — Click the "Remind All Unpaid" button on the Tax Overview page to send reminders to ALL members with unpaid, partial, or overdue taxes in one click. Personal reminders skip the general role ping to avoid spam.',

    'collect_verify_title' => 'Verifying Payments',
    'collect_verify_desc' => 'Payment verification happens automatically, but directors have additional tools:',
    'collect_verify_auto' => 'Auto-match — Runs every 6 hours. Scans wallet journal for transfers containing tax codes and matches them to bills. Handles partial payments and prevents duplicate processing.',
    'collect_verify_manual' => 'Manual verify — On the Wallet Verification page (visible to directors and admins), you can see all corporation wallet transactions and manually match payments that were not auto-detected.',
    'collect_verify_reset' => 'Reset month: if automatic payment matching went wrong for a month (e.g. double-counted transactions), run docker exec -it seat-docker-front-1 php artisan mining-manager:verify-payments --reset-month=2026-03 --dry-run to see what it would undo, then the same without --dry-run. It undoes that month\'s automatic matches and matches them again. Payments marked or assigned by hand, balance drawn from credit, and any payment it could not redo cleanly are left as they are and listed.',

    'collect_troubleshoot_title' => 'Troubleshooting Payments',
    'collect_troubleshoot_desc' => 'If a member says they paid but it is not showing: check the Wallet Verification page to see if the transaction exists. Common issues include misspelled tax codes, missing "Reason" field, or sending to the wrong corp wallet. Directors can manually mark taxes as paid from the Tax Overview page if needed.',

    'collect_tip' => 'Use the internal Diagnostic page (manually navigate to /mining-manager/diagnostic — it is not in the sidebar) > Tax Trace tab to investigate specific characters. It shows stored daily summaries, live recalculation comparison, account/alt info, and flags mismatches between the bill and what was calculated.',

    // ================================================================
    // Webhooks & Notifications
    // ================================================================
    'webhooks_notifications_title' => 'Webhooks & Notifications',
    'webhooks_notifications_intro' => 'Mining Manager can send notifications to Discord and Slack via webhooks. Each webhook is independently configured with its own URL and event toggles, so you can route different notification types to different channels.',

    'webhook_setup_title' => 'Setting Up a Webhook',
    'webhook_setup_desc' => 'To create a new webhook:',
    'webhook_setup_step_1' => 'Go to Settings > Webhooks tab and click "Add Webhook".',
    'webhook_setup_step_2' => 'Enter a name (for your reference), select the type (Discord, Slack, or Custom Webhook), and paste the webhook URL from your Discord/Slack channel settings (or your custom endpoint URL).',
    'webhook_setup_step_3' => 'Check the boxes for which notification types this webhook should receive. Each checkbox controls a specific event — only checked events are sent to this webhook.',
    'webhook_setup_step_4' => 'Optionally configure per-type notification settings on the Notifications tab: enable/disable role pinging with a Discord Role ID for specific notification types, enable user pinging for personal tax notifications (requires seat-connector), and toggle whether ISK amounts are shown.',

    'webhook_multiple_title' => 'Multiple Webhooks',
    'webhook_multiple_desc' => 'You can create as many webhooks as you need. Each webhook works independently — when a notification fires, the system checks ALL enabled webhooks and sends to every one that has that event type toggled on. This lets you route notifications to different channels:',

    'webhook_example_theft' => '#theft-alerts',
    'webhook_example_theft_desc' => 'Webhook with only theft toggles enabled. Theft detected, critical theft, active theft, and incident resolved notifications go here.',
    'webhook_example_tax' => '#tax-channel',
    'webhook_example_tax_desc' => 'Webhook with only tax toggles enabled. Tax generated, reminders, invoices, and overdue notifications go here.',
    'webhook_example_officers' => '#officers',
    'webhook_example_officers_desc' => 'Webhook with everything enabled. All notifications go here for leadership visibility.',

    'webhook_toggles_title' => 'Notification Event Toggles',
    'webhook_toggles_desc' => 'Each webhook has independent toggles for every notification type. Only events with their checkbox enabled will be sent to that webhook:',

    'webhook_toggle_category' => 'Category',
    'webhook_toggle_events' => 'Events',
    'webhook_cat_theft' => 'Theft',
    'webhook_cat_theft_events' => 'Theft Detected, Critical Theft, Active Theft, Incident Resolved',
    'webhook_cat_moon' => 'Moon',
    'webhook_cat_moon_events' => 'Moon Chunk Ready (a chunk has arrived), Jackpot Detected, Moon Chunk Unstable (capital-pilots safety warning fired ~2h before the chunk enters the unstable phase), Extraction Started (a refinery started an extraction, naming who started it), Next Extraction Planned (the refinery\'s next planned pull, once a chunk is ready, and when a pull planned more than 56 days ahead can be started), Moon Scheduled Off-Plan (an extraction set in game away from the planned time), Refinery Gone (planned pulls taken off a refinery the corporation no longer owns), Moon Extraction Cancelled, Moon Not Rescheduled (a drill left idle after its chunk arrived), Moons Need Planning (one list of refineries short of planned pulls), Metenox Cargo Bay Full (a Metenox drill\'s bay is nearly full)',
    'webhook_cat_structure_alerts' => 'Structure Alerts (cross-plugin)',
    'webhook_cat_structure_alerts_events' => 'Extraction At Risk (fuel critical, shield or armor reinforced), Extraction Lost (refinery destroyed). Requires Manager Core + Structure Manager — toggles auto-disable when either plugin is missing. SM publishes the events; MM dispatches notifications with attacker info, system security, fuel/timer details, and a one-click Structure Board deeplink.',
    'webhook_cat_events' => 'Mining Events',
    'webhook_cat_events_list' => 'Event Created, Event Started, Event Completed, Event Review (for directors: approvals, past events held, cancellations)',
    'webhook_cat_tax' => 'Tax',
    'webhook_cat_tax_events' => 'Tax Generated (broadcast), Tax Announcement (broadcast: new invoices notification without ISK amounts), Tax Reminder (personal), Tax Invoice (personal), Tax Overdue (personal), Outstanding Mining Tax (weekly digest for directors of who still owes)',
    'webhook_cat_reports' => 'Reports',
    'webhook_cat_reports_events' => 'Report Generated (when a scheduled report completes)',
    'webhook_cat_health' => 'Plugin Health',
    'webhook_cat_health_events' => 'Price Provider Trouble (price refreshes started failing, the fallback provider took over or stopped answering, or they work again), Moon Scan Missing (moons your refineries drill with no scan in SeAT, valued from the game\'s notices until they are scanned; once per new reason, and daily as well if you switch that on), Plugin Health Report (alerts switched on but reaching nobody, alerts waiting on a plugin that is not installed, and webhooks refusing messages; sent when that list changes and weekly while anything is left, to every webhook that takes it whatever its corporation, never by EVE mail)',

    'webhook_role_ping_title' => 'Discord Role Pinging',
    'webhook_role_ping_desc' => 'Role pinging is configured per notification type on the Notifications tab. Each notification type has its own "Ping Role" toggle and "Role ID" field, allowing you to ping different roles for different events (e.g., @officers for theft alerts, @miners for event announcements). Personal tax notifications (reminder, invoice, overdue) can optionally ping individual Discord users via seat-connector instead of a role. The "Show ISK Amount" toggle controls whether tax amounts are visible in notifications — disable this for privacy if the notification channel is public.',

    'webhook_role_ping_note' => 'Personal notifications (reminders, invoices, overdue) support user pinging via seat-connector, which maps SeAT characters to Discord users for individual @mentions. Role pinging on personal notifications is also available but should be used carefully to avoid spamming your officer team with individual reminders.',

    // ================================================================
    // Admin Diagnostics
    // ================================================================
    'admin_diagnostics' => 'Admin Diagnostics',
    'open_diagnostics' => 'Open Diagnostics',

    'tax_trace_title' => 'Tax Trace',
    'tax_trace_desc' => 'Pick one bill, by choosing it from a character\'s bills or by its ID or payment code, and the trace covers exactly the days that bill was billed for. Or pick a character, by name or ID, and one of the tax periods their account is billed on, or a calendar month. Download CSV saves the trace as a file. The trace shows four sections:',

    'tax_trace_section_1' => 'Character & Account Info',
    'tax_trace_section_1_desc' => 'Shows the character, their corporation, main account (which SeAT user they belong to), all alt characters under that account, the bills over those days with their status, amount, due date, tax code, the tax profile that billed them and what was billed per character, and each character\'s share of the stored and rebuilt tax.',

    'tax_trace_section_2' => 'Stored Daily Summaries',
    'tax_trace_section_2_desc' => 'Shows the actual data the system used to calculate the tax bill. Each day is expandable and shows every ore type with its quantity, unit price, total value, tax rate, event modifier, effective rate, and estimated tax. Warnings flag issues like zero prices or missing data.',

    'tax_trace_section_3' => 'Live Recalculation',
    'tax_trace_section_3_desc' => 'Works the same days out again now, the way billing does, without changing anything. If prices or rates changed since the bill went out, the difference shows here.',

    'tax_trace_section_4' => 'Mismatch Detection',
    'tax_trace_section_4_desc' => 'Automatically flags problems: stored vs live tax differences, daily summary total vs bill amount discrepancies, mining ledger dates missing daily summaries, and zero-priced ore entries.',

    'tax_trace_note' => 'The live recalculation only reads and never changes stored data. To update stored data, use the calculate-taxes or update-daily-summaries commands.',

    // Diagnostic → Notification Testing
    'notif_test_title' => 'Notification Testing',
    'notif_test_desc' => 'End-to-end testing for every notification type except the weekly Outstanding Mining Tax digest, which mining-manager:send-outstanding-digest --dry-run prints instead. Three modes of increasing scope:',
    'notif_test_preview' => 'Preview Test',
    'notif_test_preview_desc' => 'Renders the selected notification type + POSTs it to one webhook (either selected from the dropdown or a custom URL you paste in). Best for checking embed layout, colors, role pings, and single-webhook wiring. Does not write to the audit log.',
    'notif_test_live' => 'Fire Live Notification',
    'notif_test_live_desc' => 'Routes the selected type through the full notification pipeline: it goes to every subscribed, enabled webhook (respecting corp scoping + per-type toggles) and writes to the audit log. Use to verify one specific notification surface works end-to-end without waiting for a real triggering event.',
    'notif_test_chain' => 'Fire ALL (Chain)',
    'notif_test_chain_desc' => 'Sequentially fires the notification types through the full pipeline with a 1.5s delay between each, so it takes under a minute and every subscribed webhook receives one message per type in quick succession. Metenox Cargo Bay Full is left out of the chain; test it on its own. Use it after a deploy to confirm every type still goes all the way through.',
    'notif_test_chain_tip' => 'Fire ALL is the fastest way to verify all notification types after a deploy. If any type fails, its specific error is highlighted in the log so you can drill into it with Fire Live Notification.',

    // ================================================================
    // Custom Webhooks
    // ================================================================
    'custom_webhook_title' => 'Custom Webhooks',
    'custom_webhook_desc' => 'Custom webhooks receive a generic JSON payload for each notification event. You can optionally provide a custom payload template. The payload includes: event_type, notification_type, data (all notification fields), and a UTC timestamp. Use this to integrate with third-party tools, logging systems, or custom bots.',

    // ================================================================
    // Per-Type Notification Settings
    // ================================================================
    'per_type_settings_title' => 'Per-Type Notification Settings',
    'per_type_settings_desc' => 'On the Notifications tab, each notification type has individual settings:',
    'per_type_ping_role' => 'Ping Role — When enabled, the specified Discord Role ID will be @mentioned in the notification. Configure a different role for different notification types (e.g., @officers for theft, @miners for events).',
    'per_type_ping_user' => 'Ping User — For personal tax notifications (reminder, invoice, overdue), individual Discord users can be @mentioned. This requires the seat-connector package to map SeAT characters to Discord users.',
    'per_type_show_amount' => 'Show ISK Amount — For tax notifications, controls whether the ISK amount is visible in the message. Disable this for privacy if the notification channel is public.',
    'per_type_corporations' => 'Corporations: Outstanding Mining Tax only. Pick corporations and the weekly digest lists just their members, by the corporation SeAT or the plugin\'s lookups place each one in, and says which corporations it covers. With one picked, its link opens Tax Overview on that corporation. Pick none to list everyone who owes.',

    // ================================================================
    // Tax Announcement
    // ================================================================
    'tax_announcement_title' => 'Tax Announcement Notifications',
    'tax_announcement_desc' => 'Tax Announcement is a broadcast notification sent when new tax invoices are generated for a period. Unlike "Tax Generated" (which contains calculation details for directors), the announcement is a member-facing notification that informs miners their invoices are ready without showing individual ISK amounts. Configure this on both the webhook (event toggle) and the Notifications tab (global toggle).',

    // ================================================================
    // EVE Mail Status
    // ================================================================
    'evemail_status' => 'EVE Mail is not currently available as a notification channel. It requires the esi-mail.send_mail.v1 ESI scope, which is not included in SeAT\'s default SSO configuration. This may be enabled in a future update.',
];
