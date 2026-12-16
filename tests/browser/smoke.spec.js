import { test, expect } from '@playwright/test';

// Basic smoke test: login page renders and a seeded user can log in.
test('login page renders', async ({ page }) => {
    await page.goto('/login');
    await expect(page).toHaveTitle(/ReliefLink/);
    await expect(page.locator('input[name="email"]')).toBeVisible();
});

test('requester can log in and sees own requests', async ({ page }) => {
    await page.goto('/login');
    await page.fill('input[name="email"]', 'requester1@relieflink.test');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/requests');
    await expect(page.locator('h1')).toHaveText('My Requests');
});
