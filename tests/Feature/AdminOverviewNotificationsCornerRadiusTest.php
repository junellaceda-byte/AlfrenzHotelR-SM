<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminOverviewNotificationsCornerRadiusTest extends TestCase
{
    /**
     * Test that the Notifications card container, header, and footer in Administrator Overview
     * have matching border radii with no uneven corners or gaps.
     */
    public function test_admin_overview_notifications_header_and_footer_corners_match_parent_card(): void
    {
        $overviewView = file_get_contents(resource_path('views/Administrator/content/overview.blade.php'));

        // Parent card container should have card border-radius and overflow-hidden
        $this->assertStringContainsString('admin-notifications-card', $overviewView);
        $this->assertStringContainsString('overflow-hidden', $overviewView);
        $this->assertStringContainsString('border-radius: var(--radius-card', $overviewView);

        // Header should inherit parent's top border radii
        $this->assertStringContainsString('admin-notifications-header', $overviewView);
        $this->assertStringContainsString('border-top-left-radius: inherit', $overviewView);
        $this->assertStringContainsString('border-top-right-radius: inherit', $overviewView);

        // Footer should inherit parent's bottom border radii
        $this->assertStringContainsString('admin-notifications-footer', $overviewView);
        $this->assertStringContainsString('border-bottom-left-radius: inherit', $overviewView);
        $this->assertStringContainsString('border-bottom-right-radius: inherit', $overviewView);

        // Check overview.css for matching CSS definitions
        $overviewCss = file_get_contents(public_path('css/Administrator/overview.css'));

        $this->assertStringContainsString('.admin-notifications-card', $overviewCss);
        $this->assertStringContainsString('border-top-left-radius: var(--radius-card', $overviewCss);
        $this->assertStringContainsString('border-top-right-radius: var(--radius-card', $overviewCss);
        $this->assertStringContainsString('border-bottom-left-radius: var(--radius-card', $overviewCss);
        $this->assertStringContainsString('border-bottom-right-radius: var(--radius-card', $overviewCss);
    }
}
