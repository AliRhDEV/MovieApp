import { test, expect, type Page } from '@playwright/test';
import { randomUUID } from 'node:crypto';
import { registerMember } from './helpers/login.js';

test('J5: invite a follower, propose movies, vote, and confirm', async ({
    page: hostPage,
    context,
    browser,
}) => {
    test.setTimeout(90_000);

    const guestContext = await browser.newContext({
        baseURL: 'http://127.0.0.1:8010',
    });
    const guestPage = await guestContext.newPage();
    const tmdbRequests: string[] = [];

    for (const session of [context, guestContext]) {
        await session.route('**/api.themoviedb.org/**', async (route) => {
            tmdbRequests.push(route.request().url());
            await route.abort();
        });
    }

    const candidate = (page: Page, title: string) =>
        page.getByRole('article').filter({
            has: page.getByRole('link', { name: title, exact: true }),
        }).filter({ hasText: 'Proposed by' });

    const propose = async (page: Page, title: string) => {
        await page.getByLabel('Search TMDB', { exact: true }).fill(title);
        await page.getByRole('button', {
            name: 'Search movies',
            exact: true,
        }).click();

        await page.getByRole('button', {
            name: `Propose ${title}`,
            exact: true,
        }).click();

        await expect(candidate(page, title)).toBeVisible();
    };

    try {
        // Create the host and obtain their profile URL.
        await registerMember(hostPage);
        await hostPage.getByLabel('Open account menu', {
            exact: true,
        }).click();
        await hostPage.getByRole('link', {
            name: 'My profile',
            exact: true,
        }).click();

        await expect(hostPage).toHaveURL(/\/users\/\d+$/);
        const hostProfile = new URL(hostPage.url()).pathname;

        // Create a follower in a separate browser session.
        const guest = await registerMember(guestPage);
        await guestPage.goto(hostProfile);
        await guestPage.getByRole('button', {
            name: 'Follow',
            exact: true,
        }).click();

        await expect(guestPage.getByRole('button', {
            name: 'Unfollow',
            exact: true,
        })).toBeVisible();

        // Host creates a night seven days in the future.
        const title = `E2E movie night ${randomUUID()}`;
        const startsAt = new Date(
            Date.now() + 7 * 24 * 60 * 60 * 1000
        ).toISOString().slice(0, 16);

        await hostPage.goto('/movie-nights/create');
        await hostPage.getByLabel('Title', { exact: true }).fill(title);
        await hostPage.getByLabel('Date and time', {
            exact: true,
        }).fill(startsAt);
        await hostPage.getByLabel(/^Place/).fill('E2E screening room');
        await hostPage.getByRole('button', {
            name: 'Create movie night',
            exact: true,
        }).click();

        await expect(hostPage).toHaveURL(/\/movie-nights\/\d+$/);
        const nightPath = new URL(hostPage.url()).pathname;

        // Invite the follower.
        await hostPage.getByRole('checkbox', {
            name: guest.name,
            exact: true,
        }).check();
        await hostPage.getByRole('button', {
            name: 'Invite selected',
            exact: true,
        }).click();

        // Guest accepts the invitation.
        await guestPage.goto(nightPath);
        await guestPage.getByRole('button', {
            name: 'Going',
            exact: true,
        }).click();

        await expect(guestPage.getByRole('button', {
            name: 'Going',
            exact: true,
        })).toHaveAttribute('aria-pressed', 'true');

        // Each member proposes a different movie.
        await hostPage.goto(nightPath);
        await propose(hostPage, 'Inception');
        await guestPage.goto(nightPath);
        await propose(guestPage, 'Interstellar');

        // Host opens voting after both proposals are saved.
        await hostPage.goto(nightPath);
        await expect(candidate(hostPage, 'Interstellar')).toBeVisible();
        await hostPage.getByRole('button', {
            name: 'Open voting',
            exact: true,
        }).click();

        const hostVote = candidate(hostPage, 'Inception').getByRole(
            'button', { name: 'Vote', exact: true }
        );
        await hostVote.click();
        await expect(hostVote).toHaveAttribute('aria-pressed', 'true');

        await guestPage.goto(nightPath);
        const guestVote = candidate(guestPage, 'Inception').getByRole(
            'button', { name: 'Vote', exact: true }
        );
        await guestVote.click();
        await expect(guestVote).toHaveAttribute('aria-pressed', 'true');

        // Close voting and verify the selected movie.
        await hostPage.goto(nightPath);
        await expect(candidate(hostPage, 'Inception')).toContainText(
            '2 votes'
        );
        await hostPage.getByRole('button', {
            name: 'Close voting and confirm movie',
            exact: true,
        }).click();

        const hostResult = hostPage.getByRole('region', {
            name: 'We are watching',
            exact: true,
        });
        await expect(hostResult.getByRole('link', {
            name: 'Inception',
            exact: true,
        })).toBeVisible();

        await guestPage.goto(nightPath);
        await expect(guestPage.getByRole('region', {
            name: 'We are watching',
            exact: true,
        }).getByRole('link', {
            name: 'Inception',
            exact: true,
        })).toBeVisible();

        expect(tmdbRequests).toEqual([]);
    } finally {
        await guestContext.close();
    }
});