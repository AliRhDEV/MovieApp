import { test, expect } from '@playwright/test';
import { registerMember } from './helpers/login.js';

test('J3: move a watchlist movie to history', async ({ page, context }) => {
    const tmdbRequests: string[] = [];

    await context.route('**/api.themoviedb.org/**', async (route) => {
        tmdbRequests.push(route.request().url());
        await route.abort();
    });

    await registerMember(page);

    await page.getByRole('link', {
        name: 'Inception',
        exact: true,
    }).click();

    await page.getByRole('button', {
        name: 'Add to watchlist',
        exact: true,
    }).click();

    await expect(page.getByRole('button', {
        name: /In your watchlist/,
    })).toBeVisible();

    await page.getByRole('navigation', {
        name: 'Account',
        exact: true,
    }).getByRole('link', {
        name: 'Watchlist',
        exact: true,
    }).click();

    const movie = page.getByRole('article').filter({
        has: page.getByRole('link', {
            name: 'Inception',
            exact: true,
        }),
    });

    await expect(movie).toBeVisible();

    await movie.getByRole('button', {
        name: 'Mark as watched',
        exact: true,
    }).click();

    // Check that it was removed from the watchlist.
    await page.goto('/watchlist');

    await expect(page.getByRole('heading', {
        name: 'My Watchlist',
        exact: true,
    })).toBeVisible();

    await expect(page.getByRole('link', {
        name: 'Inception',
        exact: true,
    })).toHaveCount(0);

    // Follow the actual history link.
    await page.getByRole('link', {
        name: 'Watch history',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/history$/);

    await expect(page.getByRole('heading', {
        name: 'Watch History',
        exact: true,
    })).toBeVisible();

    const historyEntry = page.getByRole('article').filter({
        has: page.getByRole('link', {
            name: 'Inception',
            exact: true,
        }),
    });

    await expect(historyEntry).toHaveCount(1);
    await expect(historyEntry).toBeVisible();
    await expect(historyEntry).toContainText('Watched on');

    expect(tmdbRequests).toEqual([]);
});