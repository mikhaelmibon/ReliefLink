import { test, expect } from '@playwright/test';

// FR2 / TC02: role-based access control — direct URL attempts per role

async function login(page, email) {
    await page.context().clearCookies();
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');
}

const cases = [
    {
        role: 'requester', email: 'requester1@relieflink.test',
        allowed: ['/requests', '/requests/create', '/reports', '/profile'],
        denied: ['/browse', '/commitments', '/admin', '/admin/categories'],
    },
    {
        role: 'provider', email: 'provider1@relieflink.test',
        allowed: ['/browse', '/commitments', '/reports', '/profile'],
        denied: ['/requests', '/requests/create', '/admin', '/admin/categories'],
    },
    {
        role: 'admin', email: 'admin@relieflink.test',
        allowed: ['/admin', '/admin/categories', '/reports', '/profile'],
        denied: ['/requests', '/requests/create', '/browse', '/commitments'],
    },
];

for (const { role, email, allowed, denied } of cases) {
    test.describe(`${role} access`, () => {
        test.beforeEach(async ({ page }) => { await login(page, email); });

        for (const path of allowed) {
            test(`can open ${path}`, async ({ page }) => {
                const response = await page.goto(path);
                expect(response.status()).toBe(200);
            });
        }

        for (const path of denied) {
            test(`is denied at ${path}`, async ({ page }) => {
                const response = await page.goto(path);
                expect(response.status()).toBe(403);
            });
        }
    });
}
