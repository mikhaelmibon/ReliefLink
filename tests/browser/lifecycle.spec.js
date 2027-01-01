import { test, expect } from '@playwright/test';

// TC04/TC05/TC07 end-to-end: the complete request lifecycle across two roles.
// Serial because each step depends on the state left by the previous one.

test.describe.configure({ mode: 'serial' });

const REQUEST_TITLE = 'Playwright E2E meals for 12 families';

async function login(page, email) {
    await page.context().clearCookies();
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForLoadState('networkidle');
}

test('1. requester posts a structured aid request (FR4)', async ({ page }) => {
    await login(page, 'requester1@relieflink.test');
    await page.goto('/requests/create');
    await page.fill('input[name="title"]', REQUEST_TITLE);
    await page.selectOption('select[name="category_id"]', { label: 'Food' });
    await page.fill('input[name="quantity"]', '12');
    await page.selectOption('select[name="urgency_level"]', 'high');
    await page.fill('textarea[name="location"]', 'Playwright Test Village, Kelantan');
    await page.click('button:has-text("Post request")');
    await expect(page.locator('.badge')).toHaveText('OPEN');
    await expect(page.locator('h1')).toHaveText(REQUEST_TITLE);
});

test('2. requester can edit while OPEN (FR5)', async ({ page }) => {
    await login(page, 'requester1@relieflink.test');
    await page.goto('/requests');
    await page.click(`a:has-text("${REQUEST_TITLE}")`);
    await page.click('a:has-text("Edit")');
    await page.fill('input[name="quantity"]', '15');
    await page.click('button:has-text("Save changes")');
    await expect(page.locator('.detail-list dd', { hasText: /^15$/ }).first()).toBeVisible();
});

test('3. verified provider sees it in browse and commits (FR6, FR7)', async ({ page }) => {
    await login(page, 'provider1@relieflink.test');
    await page.goto('/browse');
    await expect(page.locator(`a:has-text("${REQUEST_TITLE}")`)).toBeVisible();
    await page.click(`a:has-text("${REQUEST_TITLE}")`);
    page.once('dialog', d => d.accept());
    await page.click('button:has-text("Commit to fulfil")');
    await page.waitForURL('**/commitments');
    await expect(page.locator(`a:has-text("${REQUEST_TITLE}")`)).toBeVisible();
});

test('4. request is now COMMITTED and no commit button remains (FR7)', async ({ page }) => {
    await login(page, 'provider2@relieflink.test');
    await page.goto('/browse');
    // committed request no longer appears in open browsing
    await expect(page.locator(`a:has-text("${REQUEST_TITLE}")`)).toHaveCount(0);
    // direct URL: detail page shows no commit button
    await login(page, 'provider1@relieflink.test');
    await page.goto('/commitments');
    await page.click(`a:has-text("${REQUEST_TITLE}")`);
    await expect(page.locator('button:has-text("Commit to fulfil")')).toHaveCount(0);
    await expect(page.locator('.badge').first()).toHaveText('COMMITTED');
});

test('5. provider updates PENDING to IN_TRANSIT to DELIVERED (FR8)', async ({ page }) => {
    await login(page, 'provider1@relieflink.test');
    await page.goto('/commitments');
    const row = page.locator('tr', { hasText: REQUEST_TITLE });
    await expect(row.locator('.badge')).toHaveText('PENDING');

    await row.locator('button:has-text("Mark in transit")').click();
    await expect(page.locator('tr', { hasText: REQUEST_TITLE }).locator('.badge')).toHaveText('IN TRANSIT');

    await page.locator('tr', { hasText: REQUEST_TITLE }).locator('button:has-text("Mark delivered")').click();
    await expect(page.locator('tr', { hasText: REQUEST_TITLE }).locator('.badge')).toHaveText('DELIVERED');

    // timestamps must be recorded for each update (FR8)
    const cells = await page.locator('tr', { hasText: REQUEST_TITLE }).locator('td').allTextContents();
    expect(cells[3]).not.toBe('—'); // committed
    expect(cells[4]).not.toBe('—'); // in transit
    expect(cells[5]).not.toBe('—'); // delivered
});

test('6. requester marks as received, request becomes FULFILLED (FR5)', async ({ page }) => {
    await login(page, 'requester1@relieflink.test');
    await page.goto('/requests');
    await page.click(`a:has-text("${REQUEST_TITLE}")`);
    page.once('dialog', d => d.accept());
    await page.click('button:has-text("Mark as received")');
    await expect(page.locator('.badge').first()).toHaveText('FULFILLED');
});
