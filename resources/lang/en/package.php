<?php

declare(strict_types=1);

return [
    'denied_monthly_budget' => 'The monthly AI budget has been used up, so this AI action was not run. Ask an administrator to raise the budget or wait until next month.',
    'denied_daily_limit' => 'You have reached your daily AI spending limit, so this AI action was not run. Try again tomorrow or ask an administrator to raise the limit.',
    'warning_subject' => 'AI spending has reached :percent% of the monthly budget',
    'warning_body' => 'Estimated AI spending this month is :spend :currency of the :budget :currency budget (the :percent% warning level).',
    'warning_next_step' => 'Open AI Usage in the admin to see what is using the budget, or change the limits in the AI Spend Caps settings.',
    'settings_monthly_budget' => 'Monthly budget',
    'settings_monthly_budget_info' => 'The most that may be spent on AI in a calendar month, in the configured currency. Use 0 for no limit. Spend is estimated from tokens and the price list in the package config.',
    'settings_per_user_daily_limit' => 'Daily limit per person',
    'settings_per_user_daily_limit_info' => 'The most one person may spend on AI in a day. Use 0 for no limit.',
    'settings_hard_stop' => 'Stop AI actions at the limit',
    'settings_hard_stop_info' => 'When on, AI actions are refused once a limit is reached. When off, limits only trigger the warning email.',
    'settings_warning_percent' => 'Warn at (% of monthly budget)',
    'settings_warning_percent_info' => 'The warning email is sent once a month when spending first reaches this share of the budget. Use 0 to turn the warning off.',
    'settings_warning_email' => 'Warning email address',
    'settings_warning_email_info' => 'Where the monthly budget warning is sent. Leave empty to send no email.',
    'usage_navigation_label' => 'AI usage',
    'usage_title' => 'AI usage',
    'usage_subheading' => 'Estimated AI spending this month.',
    'usage_month_heading' => 'This month',
    'usage_of_budget' => 'of a :budget :currency monthly budget',
    'usage_no_budget' => 'No monthly budget is set.',
    'usage_estimate_note' => 'Estimated from recorded tokens and the configured price list, not from a provider invoice.',
    'usage_by_capability' => 'By AI action',
    'usage_by_user' => 'By user',
    'usage_by_site' => 'By site',
    'usage_empty' => 'Nothing recorded this month.',
];
