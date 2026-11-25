import { expect, type Page } from '@playwright/test';
import { randomUUID } from 'node:crypto';

export async function registerMember(page: Page) {
    const member = {
        name: `E2E Member ${randomUUID()}`,
        email: `e2e-${Date.now()}-${randomUUID()}@example.test`,
        password: 'E2ePassword123!',
    };

    await page.goto('/register');
    await page.getByLabel('Name', { exact: true }).fill(member.name);
    await page.getByLabel('Email', { exact: true }).fill(member.email);
    await page.getByLabel('Password (at least 8 characters)', {
        exact: true,
    }).fill(member.password);
    await page.getByLabel('Confirm password', {
        exact: true,
    }).fill(member.password);

    await page.getByRole('button', {
        name: 'Register',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/movies$/);

    return member;
}

export async function loginMember(
    page: Page,
    member: { email: string; password: string },
) {
    await page.goto('/login');
    await page.getByLabel('Email', { exact: true }).fill(member.email);
    await page.getByLabel('Password', { exact: true }).fill(member.password);

    await page.getByRole('button', {
        name: 'Log in',
        exact: true,
    }).click();

    await expect(page).toHaveURL(/\/movies$/);
}