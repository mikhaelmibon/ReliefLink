import { test, expect } from '@playwright/test';

// FR1 / TC01: authentication behaviour

test('valid login creates a session and lands on role home', async ({ page }) => {
    await page.goto('/login');
    await page.fill('input[name="email"]', 'requester1@relieflink.test');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/requests');
    await expect(page.locator('h1')).toHaveText('My Requests');
});

test('invalid credentials do not create a session', async ({ page }) => {
    await page.goto('/login');
    await page.fill('input[name="email"]', 'requester1@relieflink.test');
    await page.fill('input[name="password"]', 'wrong-password');
    await page.click('button[type="submit"]');
    // still on login, error shown, no redirect into the app
    await expect(page).toHaveURL(/login/);
    await expect(page.locator('.field-error').first()).toBeVisible();
    await page.goto('/requests');
    await expect(page).toHaveURL(/login/); // still no session
});

test('unauthenticated access to protected pages redirects to login', async ({ page }) => {
    for (const path of ['/requests', '/browse', '/commitments', '/admin', '/profile', '/reports']) {
        await page.goto(path);
        await expect(page).toHaveURL(/login/);
    }
});

test('logout ends the session', async ({ page }) => {
    await page.goto('/login');
    await page.fill('input[name="email"]', 'requester1@relieflink.test');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/requests');
    await page.goto('/profile');
    await page.click('button:has-text("Log out")');
    await expect(page).toHaveURL(/login/);
    await page.goto('/requests');
    await expect(page).toHaveURL(/login/);
});
