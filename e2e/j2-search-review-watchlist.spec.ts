import { test, expect } from '@playwright/test';
import { registerMember } from './helpers/login.js';

test('J2: search, add to watchlist, and post a review', async ({
    page,
    context,
}) => {
    const tmdbRequests: string[] = [];

    await context.route('**/api.themoviedb.org/**', async (route) => {
        tmdbRequests.push(route.request().url());
        await route.abort();
    });

    await registerMember(page);

    await page.getByRole('textbox', {
        name: 'Movie title',
        exact: true,
    }).fill('Inception');

    await page.getByRole('button', {
        name: 'Search',
        exact: true,
    }).click();

    await page.getByRole('link', {
        name: 'Inception',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/movies\/27205$/);

    await page.getByRole('button', {
        name: 'Add to watchlist',
        exact: true,
    }).click();

    await expect(page.getByRole('button', {
        name: /In your watchlist/,
    })).toBeVisible();

    const review = 'An excellent movie with a wonderful story. E2E journey two.';

    await page.getByLabel('Rating (1 to 5)', {
        exact: true,
    }).selectOption('5');

    await page.getByLabel('Review (optional)', {
        exact: true,
    }).fill(review);

    await page.getByRole('button', {
        name: 'Post review',
        exact: true,
    }).click();

    await expect(
        page.getByRole('article').filter({
            has: page.getByRole('heading', {
                name: 'Your review',
                exact: true,
            }),
        })
    ).toContainText('Rating: 5/5');

    await expect(page.getByText(review, {
        exact: true,
    }).first()).toBeVisible();

    await page.getByRole('navigation', {
        name: 'Account',
        exact: true,
    }).getByRole('link', {
        name: 'Watchlist',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/watchlist$/);
    await expect(page.getByRole('heading', {
        name: 'My Watchlist',
        exact: true,
    })).toBeVisible();

    await expect(page.getByRole('link', {
        name: 'Inception',
        exact: true,
    })).toBeVisible();

    expect(tmdbRequests).toEqual([]);
});