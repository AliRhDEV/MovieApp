import { test, expect } from '@playwright/test';
import { registerMember } from './helpers/login.js';

test('J4: follow a member and see their review in the feed', async ({
    page,
    context,
    browser,
}) => {
    test.setTimeout(60_000);

    const memberBContext = await browser.newContext({
        baseURL: 'http://127.0.0.1:8010',
    });
    const memberBPage = await memberBContext.newPage();
    const tmdbRequests: string[] = [];

    for (const session of [context, memberBContext]) {
        await session.route('**/api.themoviedb.org/**', async (route) => {
            tmdbRequests.push(route.request().url());
            await route.abort();
        });
    }

    try {
        // Create B and discover their profile URL through the interface.
        const memberB = await registerMember(memberBPage);

        await memberBPage.getByLabel('Open account menu', {
            exact: true,
        }).click();

        await memberBPage.getByRole('link', {
            name: 'My profile',
            exact: true,
        }).click();

        await expect(memberBPage).toHaveURL(/\/users\/\d+$/);
        const profilePath = new URL(memberBPage.url()).pathname;

        // Create A in a separate session, then follow B.
        await registerMember(page);
        await page.goto(profilePath);

        await expect(page.getByRole('heading', {
            name: memberB.name,
            exact: true,
        })).toBeVisible();

        await page.getByRole('button', {
            name: 'Follow',
            exact: true,
        }).click();

        await expect(page.getByRole('button', {
            name: 'Unfollow',
            exact: true,
        })).toBeVisible();

        // B posts a new review after A follows them.
        await memberBPage.goto('/movies');

        await memberBPage.getByRole('link', {
            name: 'Inception',
            exact: true,
        }).click();

        const review = `An excellent movie shared by ${memberB.name}.`;

        await memberBPage.getByLabel('Rating (1 to 5)', {
            exact: true,
        }).selectOption('5');

        await memberBPage.getByLabel('Review (optional)', {
            exact: true,
        }).fill(review);

        await memberBPage.getByRole('button', {
            name: 'Post review',
            exact: true,
        }).click();

        await expect(memberBPage.getByText(review, {
            exact: true,
        }).first()).toBeVisible();

        // A opens the feed and sees B's review.
        await page.getByRole('navigation', {
            name: 'Account',
            exact: true,
        }).getByRole('link', {
            name: 'Feed',
            exact: true,
        }).click();

        await expect(page).toHaveURL(/\/feed$/);

        const activity = page.getByRole('article').filter({
            has: page.getByText(review, { exact: true }),
        });

        await expect(activity).toHaveCount(1);
        await expect(activity).toBeVisible();

        await expect(activity.getByRole('link', {
            name: memberB.name,
            exact: true,
        })).toBeVisible();

        await expect(activity.getByRole('link', {
            name: 'Inception',
            exact: true,
        })).toBeVisible();

        await expect(activity).toContainText('5/5');
        expect(tmdbRequests).toEqual([]);
    } finally {
        await memberBContext.close();
    }
});