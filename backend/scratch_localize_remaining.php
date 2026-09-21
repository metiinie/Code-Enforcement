<?php
/**
 * Localize remaining nav groups: Quarterly Reports, Users, Announcements, Site Settings
 * Uses exact string-pair replacements (search => replace) to avoid regex issues.
 */

$targets = [

    // ===== CATEGORY 1: QuarterlyReportResource.php =====
    'app/Filament/Resources/QuarterlyReportResource.php' => [
        "Section::make('Report Identity')" => "Section::make(__('Report Identity'))",
        "Section::make('Statistics')" => "Section::make(__('Statistics'))",
        "Section::make('Report Content')" => "Section::make(__('Report Content'))",
        "->label('Report Title')" => "->label(__('Report Title'))",
        "->label('Quarter')" => "->label(__('Quarter'))",
        "->label('Year')" => "->label(__('Year'))",
        "->label('Period Start')" => "->label(__('Period Start'))",
        "->label('Period End')" => "->label(__('Period End'))",
        "->label('Department (if specific)')" => "->label(__('Department (if specific)'))",
        "->placeholder('All Departments')" => "->placeholder(__('All Departments'))",
        "->label('Total Complaints')" => "->label(__('Total Complaints'))",
        "->label('Resolved Complaints')" => "->label(__('Resolved Complaints'))",
        "->label('Pending Complaints')" => "->label(__('Pending Complaints'))",
        "->label('Total Tips Received')" => "->label(__('Total Tips Received'))",
        "->label('Verified Tips')" => "->label(__('Verified Tips'))",
        "->label('Total Escalations')" => "->label(__('Total Escalations'))",
        "->label('Executive Summary')" => "->label(__('Executive Summary'))",
        "->label('Recommendations')" => "->label(__('Recommendations'))",
        "->label('Prepared By')" => "->label(__('Prepared By'))",
        "->label('Approved By')" => "->label(__('Approved By'))",
        "->label('Report Status')" => "->label(__('Report Status'))",
        "->label('Attach Report File (PDF)')" => "->label(__('Attach Report File (PDF)'))",
        "->label('Complaints')" => "->label(__('Complaints'))",
        "->label('Resolved')" => "->label(__('Resolved'))",
        "->label('Pending')" => "->label(__('Pending'))",
        "->label('Created')" => "->label(__('Created'))",
        // Form option arrays
        "'Q1' => 'Q1 (January–March)'" => "'Q1' => __('Q1 (January–March)')",
        "'Q2' => 'Q2 (April–June)'" => "'Q2' => __('Q2 (April–June)')",
        "'Q3' => 'Q3 (July–September)'" => "'Q3' => __('Q3 (July–September)')",
        "'Q4' => 'Q4 (October–December)'" => "'Q4' => __('Q4 (October–December)')",
        "'draft' => 'Draft'" => "'draft' => __('Draft')",
        "'under_review' => 'Under Review'" => "'under_review' => __('Under Review')",
        "'approved' => 'Approved'" => "'approved' => __('Approved')",
        "'published' => 'Published'" => "'published' => __('Published')",
        // Filter options (Q1-Q4 bare)
        "'Q1' => 'Q1'" => "'Q1' => __('Q1')",
        "'Q2' => 'Q2'" => "'Q2' => __('Q2')",
        "'Q3' => 'Q3'" => "'Q3' => __('Q3')",
        "'Q4' => 'Q4'" => "'Q4' => __('Q4')",
        // Filter status options (already matched above via 'draft' => 'Draft' etc.)
    ],

    // ===== CATEGORY 4: UserResource.php =====
    'app/Filament/Resources/UserResource.php' => [
        "->label('Sub-City (ክፍለ ከተማ)')" => "->label(__('Sub-City (ክፍለ ከተማ)'))",
        "->label('Woreda (ወረዳ)')" => "->label(__('Woreda (ወረዳ)'))",
        "->label('Sub-City')" => "->label(__('Sub-City'))",
        "->label('Woreda')" => "->label(__('Woreda'))",
    ],

    // ===== CATEGORY 5: AnnouncementForm.php =====
    'app/Filament/Resources/Announcements/Schemas/AnnouncementForm.php' => [
        "Section::make('Announcement Details')" => "Section::make(__('Announcement Details'))",
        "->label('Title (English)')" => "->label(__('Title (English)'))",
        "->label('Title (Amharic)')" => "->label(__('Title (Amharic)'))",
        "->label('Content (English)')" => "->label(__('Content (English)'))",
        "->label('Content (Amharic)')" => "->label(__('Content (Amharic)'))",
        "->label('Publish Date')" => "->label(__('Publish Date'))",
        "->label('Mark as Urgent (Red Badge)')" => "->label(__('Mark as Urgent (Red Badge)'))",
        "->label('Active / Visible')" => "->label(__('Active / Visible'))",
    ],

    // ===== CATEGORY 5: AnnouncementsTable.php =====
    'app/Filament/Resources/Announcements/Tables/AnnouncementsTable.php' => [
        "TextColumn::make('title_en')" => "TextColumn::make('title_en')\n                    ->label(__('Title (English)'))",
        "TextColumn::make('title_am')" => "TextColumn::make('title_am')\n                    ->label(__('Title (Amharic)'))",
        "ImageColumn::make('featured_image')" => "ImageColumn::make('featured_image')\n                    ->label(__('Featured Image'))",
        "IconColumn::make('is_urgent')" => "IconColumn::make('is_urgent')\n                    ->label(__('Urgent'))",
        "IconColumn::make('is_active')" => "IconColumn::make('is_active')\n                    ->label(__('Active'))",
        "TextColumn::make('publish_date')" => "TextColumn::make('publish_date')\n                    ->label(__('Publish Date'))",
        "TextColumn::make('created_at')\n                    ->dateTime()" => "TextColumn::make('created_at')\n                    ->label(__('Created'))\n                    ->dateTime()",
        "TextColumn::make('updated_at')\n                    ->dateTime()" => "TextColumn::make('updated_at')\n                    ->label(__('Updated'))\n                    ->dateTime()",
    ],

    // ===== CATEGORY 6: ManageSettings.php =====
    'app/Filament/Pages/ManageSettings.php' => [
        "Tabs::make('Site Settings')" => "Tabs::make(__('Site Settings'))",
        "Tab::make('General')" => "Tab::make(__('General'))",
        "Tab::make('Contact')" => "Tab::make(__('Contact'))",
        "Tab::make('Appearance')" => "Tab::make(__('Appearance'))",
        "Tab::make('Hero')" => "Tab::make(__('Hero'))",
        "Tab::make('SEO')" => "Tab::make(__('SEO'))",
        "Tab::make('Features')" => "Tab::make(__('Features'))",
        "Tab::make('FAQs')" => "Tab::make(__('FAQs'))",
        "Section::make('Organization Information')" => "Section::make(__('Organization Information'))",
        "Section::make('Logos & Branding')" => "Section::make(__('Logos & Branding'))",
        "Section::make('Contact Details')" => "Section::make(__('Contact Details'))",
        "Section::make('Working Hours')" => "Section::make(__('Working Hours'))",
        "Section::make('Brand Colors')" => "Section::make(__('Brand Colors'))",
        "Section::make('Hero Content')" => "Section::make(__('Hero Content'))",
        "Section::make('Statistics')" => "Section::make(__('Statistics'))",
        "Section::make('Search Engine Optimization')" => "Section::make(__('Search Engine Optimization'))",
        "Section::make('Module Toggles')" => "Section::make(__('Module Toggles'))",
        "Section::make('Frequently Asked Questions')" => "Section::make(__('Frequently Asked Questions'))",
        "->label('Organization Name (አማርኛ)')" => "->label(__('Organization Name (Amharic)'))",
        "->label('Organization Name (English)')" => "->label(__('Organization Name (English)'))",
        "->label('Tagline (አማርኛ)')" => "->label(__('Tagline (Amharic)'))",
        "->label('Tagline (English)')" => "->label(__('Tagline (English)'))",
        "->label('Footer Text (አማርኛ)')" => "->label(__('Footer Text (Amharic)'))",
        "->label('Footer Text (English)')" => "->label(__('Footer Text (English)'))",
        "->label('Copyright Text')" => "->label(__('Copyright Text'))",
        "->label('Logo (Light Background)')" => "->label(__('Logo (Light Background)'))",
        "->label('Logo (Dark Background)')" => "->label(__('Logo (Dark Background)'))",
        "->label('Favicon')" => "->label(__('Favicon'))",
        "->label('Open Graph Image')" => "->label(__('Open Graph Image'))",
        "->label('Primary Phone')" => "->label(__('Primary Phone'))",
        "->label('Secondary Phone')" => "->label(__('Secondary Phone'))",
        "->label('Primary Email')" => "->label(__('Primary Email'))",
        "->label('Secondary Email')" => "->label(__('Secondary Email'))",
        "->label('Address (አማርኛ)')" => "->label(__('Address (Amharic)'))",
        "->label('Address (English)')" => "->label(__('Address (English)'))",
        "->label('Hero Title (አማርኛ)')" => "->label(__('Hero Title (Amharic)'))",
        "->label('Hero Title (English)')" => "->label(__('Hero Title (English)'))",
        "->label('Hero Subtitle (አማርኛ)')" => "->label(__('Hero Subtitle (Amharic)'))",
        "->label('Hero Subtitle (English)')" => "->label(__('Hero Subtitle (English)'))",
        "->label('Hero Description (English)')" => "->label(__('Hero Description (English)'))",
        "->label('Hero Tagline (አማርኛ)')" => "->label(__('Hero Tagline (Amharic)'))",
        "->label('Site Title')" => "->label(__('Site Title'))",
        "->label('Meta Description')" => "->label(__('Meta Description'))",
        "->label('Meta Keywords')" => "->label(__('Meta Keywords'))",
        "->label('Question (አማርኛ)')" => "->label(__('Question (Amharic)'))",
        "->label('Question (English)')" => "->label(__('Question (English)'))",
        "->label('Answer (አማርኛ)')" => "->label(__('Answer (Amharic)'))",
        "->label('Answer (English)')" => "->label(__('Answer (English)'))",
        "->label('Label (አማርኛ)')" => "->label(__('Label (Amharic)'))",
        "->label('Label (English)')" => "->label(__('Label (English)'))",
        "->label('Value')" => "->label(__('Value'))",
        "->title('Settings saved successfully!')" => "->title(__('Settings saved successfully!'))",
    ],
];

$updated = 0;
foreach ($targets as $file => $replacements) {
    if (!file_exists($file)) {
        echo "SKIP (not found): $file\n";
        continue;
    }
    $content = file_get_contents($file);
    $changed = false;
    foreach ($replacements as $search => $replace) {
        if (strpos($content, $search) !== false) {
            $content = str_replace($search, $replace, $content);
            $changed = true;
        }
    }
    if ($changed) {
        file_put_contents($file, $content);
        echo "UPDATED: $file\n";
        $updated++;
    } else {
        echo "NO CHANGES: $file\n";
    }
}
echo "\nTotal files updated: $updated\n";
