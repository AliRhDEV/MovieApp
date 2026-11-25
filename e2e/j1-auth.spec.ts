import { test, expect } from '@playwright/test';
import { randomUUID } from 'node:crypto';

test('J1: register, log out, and log in again', async ({ page, context }) => {
    const email = `e2e-${Date.now()}-${randomUUID()}@example.test`;
    const password = 'E2ePassword123!';
    const tmdbRequests: string[] = [];

    await context.route('**/api.themoviedb.org/**', async (route) => {
        tmdbRequests.push(route.request().url());
        await route.abort();
    });

    await page.goto('/register');

    await page.getByLabel('Name', { exact: true }).fill('E2E Member');
    await page.getByLabel('Email', { exact: true }).fill(email);
    await page.getByLabel('Password (at least 8 characters)', {
        exact: true,
    }).fill(password);
    await page.getByLabel('Confirm password', { exact: true }).fill(password);

    await page.getByRole('button', {
        name: 'Register',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/movies$/);

    await page.getByLabel('Open account menu', { exact: true }).click();

    await page.getByRole('button', {
        name: 'Log out',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/login$/);

    await page.getByLabel('Email', { exact: true }).fill(email);
    await page.getByLabel('Password', { exact: true }).fill(password);

    await page.getByRole('button', {
        name: 'Log in',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/movies$/);
    await expect(
        page.getByLabel('Open account menu', { exact: true })
    ).toBeVisible();

    expect(tmdbRequests).toEqual([]);
});