// The Socket kind (#32): two pages of the chat lobby, each with its own
// WebSocket to /ws/chat, on the socket server the page names (gate:23's
// compiled one) or through the proxy on the page's own host (DDEV). A line
// sent from one page reaches both, as the room's broadcast, so fan-out
// between connections holds on whichever server answers. Each line carries a
// fresh word, since the room is shared. It fails on a console error, as
// tessera.spec.ts's tests do.

import { expect, test, type Page } from '@playwright/test';

const errors: string[] = [];

test.beforeEach(({ page }) => {
    errors.length = 0;
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(error.message));
});

test.afterEach(() => {
    expect(errors).toEqual([]);
});

async function openLobby(page: Page): Promise<void> {
    await page.goto('/chat');
    await expect(page.locator('#chat[data-state="joined"]')).toHaveCount(1, { timeout: 10_000 });
}

test('a line sent from one page reaches both', async ({ page, context }) => {
    await openLobby(page);
    const other = await context.newPage();
    await openLobby(other);

    const line = `hello ${Date.now()}`;
    await other.locator('#chat-text').fill(line);
    await other.locator('#chat-send').click();

    await expect(page.locator('#chat-log li', { hasText: `guest: ${line}` })).toHaveCount(1, { timeout: 10_000 });
    await expect(other.locator('#chat-log li', { hasText: `guest: ${line}` })).toHaveCount(1, { timeout: 10_000 });
    await expect(other.locator('#chat-text')).toHaveValue('');
    await expect(other).toHaveURL(/\/chat$/);
});
