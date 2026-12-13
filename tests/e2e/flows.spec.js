import { expect, test } from '@playwright/test';

const adminEmail = 'alhassan@aliumahamastadium.gh';
const adminPassword = 'password';

async function screenshotAt(page, testInfo, name, width, height) {
    await page.setViewportSize({ width, height });
    await page.screenshot({
        path: testInfo.outputPath(`${name}-${width}.png`),
        fullPage: true,
        animations: 'disabled',
    });
}

async function expectNoPageOverflow(page) {
    const dimensions = await page.evaluate(() => ({
        clientWidth: document.documentElement.clientWidth,
        scrollWidth: document.documentElement.scrollWidth,
    }));

    expect(dimensions.scrollWidth).toBeLessThanOrEqual(dimensions.clientWidth);
}

async function signInAsAdmin(page) {
    await page.goto('/login');
    await page.getByLabel('Email address').fill(adminEmail);
    await page.getByRole('textbox', { name: 'Password' }).fill(adminPassword);
    await page.getByRole('button', { name: 'Sign In' }).click();
    await expect(page).toHaveURL(/\/admin$/);
}

test('public booking form renders, validates, and fits mobile', async ({ page }, testInfo) => {
    await page.goto('/booking');
    await expect(page.getByRole('heading', { name: 'Book a Facility' })).toBeVisible();
    await expect(page.getByLabel('Facility')).toBeVisible();
    await expect(page.getByLabel('Date')).toBeVisible();
    await screenshotAt(page, testInfo, 'public-booking-desktop', 1440, 1000);

    await page.getByRole('button', { name: 'Submit Reservation Request' }).click();
    await expect(page.locator('#bookingFacilityError')).toBeVisible();
    await expect(page.locator('#bookingDateError')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'public-booking-mobile', 390, 844);
});

test('homepage stadium gallery loads licensed photos and supports accessible controls', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');

    const slider = page.getByRole('region', { name: 'Aliu Mahama Stadium photo gallery' });
    const slides = slider.locator('[data-hero-slide]');
    await expect(slides).toHaveCount(3);
    await expect(slides.nth(0)).toHaveAttribute('aria-hidden', 'false');
    await expect(slider.getByRole('link', { name: 'Photo by Togs-sida' })).toHaveAttribute(
        'href',
        'https://commons.wikimedia.org/wiki/File:ALIU_MAHAMA_SPORT_STADIUM_-_TAMALE..jpg',
    );

    const firstImageLoaded = await slides.nth(0).locator('img').evaluate((image) => image.complete && image.naturalWidth > 0);
    expect(firstImageLoaded).toBe(true);

    await slider.getByRole('button', { name: 'Next photo' }).click();
    await expect(slides.nth(0)).toHaveAttribute('aria-hidden', 'true');
    await expect(slides.nth(1)).toHaveAttribute('aria-hidden', 'false');
    await expect(slider.getByRole('link', { name: 'Photo by Samaru Samaru' })).toBeVisible();
    await expect(slider.getByRole('button', { name: 'Play slideshow' })).toHaveAttribute('aria-pressed', 'true');

    await slider.getByRole('button', { name: 'Play slideshow' }).click();
    await expect(slider.getByRole('button', { name: 'Pause slideshow' })).toHaveAttribute('aria-pressed', 'false');

    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
});

test('homepage stadium gallery advances automatically when motion is allowed', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('[data-hero-slide]').nth(1)).toHaveAttribute('aria-hidden', 'false', { timeout: 10000 });
});

test('visitors see the online checkout details for paid event tickets', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/events');

    const eventCard = page.locator('.event-card').filter({ hasText: 'Real Tamale United vs Asante Kotoko' });
    await expect(eventCard.locator('.event-poster-fallback')).toBeVisible();
    await eventCard.getByRole('button', { name: 'Get tickets' }).click();

    const modal = page.locator('#ticketReservationModal');
    await expect(modal).toBeVisible();
    await modal.getByLabel('Number of tickets').fill('2');
    await expect(modal).toContainText('Total: GH₵100.00.');
    await expect(modal).toContainText('secure payment page');
    await expect(modal.getByRole('button', { name: 'Continue to payment' })).toBeInViewport();
});

test('contact form is labelled and responsive', async ({ page }, testInfo) => {
    await page.goto('/contact', { waitUntil: 'domcontentloaded' });

    for (const label of ['Name', 'Email', 'Subject', 'Message']) {
        await expect(page.getByLabel(label)).toBeVisible();
    }

    await screenshotAt(page, testInfo, 'contact-desktop', 1440, 1000);
    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'contact-mobile', 390, 844);
});

test('login and registration forms expose labelled fields', async ({ page }, testInfo) => {
    await page.goto('/login');
    const email = page.getByLabel('Email address');
    const password = page.getByRole('textbox', { name: 'Password' });
    await expect(email).toBeVisible();
    await expect(password).toBeVisible();

    await page.getByRole('button', { name: 'Show password' }).click();
    await expect(password).toHaveAttribute('type', 'text');
    await page.getByRole('button', { name: 'Hide password' }).click();
    await expect(password).toHaveAttribute('type', 'password');
    await screenshotAt(page, testInfo, 'login-desktop', 1440, 1000);

    await page.goto('/register');
    await expect(page.getByRole('heading', { name: 'Create your account' })).toBeVisible();

    for (const label of ['First name', 'Last name', 'Organisation (optional)', 'Email address', 'Password']) {
        await expect(page.getByLabel(label)).toBeVisible();
    }

    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'register-mobile', 390, 844);
});

test('password recovery and verification forms expose labelled fields', async ({ page }, testInfo) => {
    await page.goto('/forgot-password');
    await expect(page.getByLabel('Email address')).toBeVisible();
    await screenshotAt(page, testInfo, 'forgot-password-desktop', 1440, 1000);

    await page.goto('/reset-password/test-token');
    await expect(page.getByLabel('New password', { exact: true })).toBeVisible();
    await expect(page.getByLabel('Confirm new password')).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'reset-password-mobile', 390, 844);

    await page.goto('/verify-otp');
    for (let digit = 1; digit <= 6; digit++) {
        await expect(page.getByRole('textbox', { name: `Verification code digit ${digit}` })).toBeVisible();
    }

    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'verify-otp-mobile', 390, 844);
});

test('admin dashboard renders at desktop and mobile widths', async ({ page }, testInfo) => {
    await signInAsAdmin(page);
    await expect(page.getByText('Booking amounts & active bookings')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Active bookings by facility' })).toBeVisible();
    await expect(page.locator('canvas').first()).toBeVisible();
    await screenshotAt(page, testInfo, 'admin-dashboard-desktop', 1440, 1000);

    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'admin-dashboard-mobile', 390, 844);
});

test('admin reports charts initialize without page errors', async ({ page }, testInfo) => {
    await signInAsAdmin(page);
    const pageErrors = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));

    await page.goto('/admin/reports');
    await expect(page.getByRole('heading', { name: 'Reports & Analytics' })).toBeVisible();
    await expect.poll(() => page.locator('canvas[data-rendered="1"]').count()).toBe(3);
    expect(pageErrors).toEqual([]);
    await screenshotAt(page, testInfo, 'admin-reports-desktop', 1440, 1000);

    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'admin-reports-mobile', 390, 844);
});

test('unsupported settings sections are visibly disabled', async ({ page }, testInfo) => {
    await signInAsAdmin(page);
    await page.goto('/admin/settings');

    await expect(page.getByRole('button', { name: 'Security Unavailable' })).toBeDisabled();
    await expect(page.getByRole('button', { name: 'Facility defaults Unavailable' })).toBeDisabled();
    await screenshotAt(page, testInfo, 'admin-settings-desktop', 1440, 1000);

    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);
    await screenshotAt(page, testInfo, 'admin-settings-mobile', 390, 844);
});

test('admins can update homepage gallery content from settings', async ({ page }) => {
    await signInAsAdmin(page);
    await page.goto('/admin/settings');
    await page.getByRole('button', { name: 'Homepage gallery' }).click();
    await expect(page.getByRole('heading', { name: 'Homepage photo gallery' })).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);

    await page.getByRole('button', { name: 'Edit Pitch and athletics track' }).click();
    const modal = page.locator('#homepageSlideModal');
    await expect(modal).toBeVisible();
    await expect(modal.getByRole('button', { name: 'Save photo' })).toBeInViewport();
    await expectNoPageOverflow(page);
    await modal.getByLabel('Photo caption').fill('Community athletics festival');
    await modal.getByLabel('Alternative text').fill('Runners compete on the stadium track');
    await modal.getByLabel('Photographer / credit').fill('Stadium Office');
    await modal.getByLabel('Photo source URL').fill('https://stadium.example.org/photos/community-track');
    await modal.getByLabel('License', { exact: true }).fill('Stadium media license');
    await modal.getByLabel('License URL').fill('https://stadium.example.org/media-license');
    await modal.getByRole('button', { name: 'Save photo' }).click();

    await expect(modal).toBeHidden();
    await expect(page.getByRole('status')).toContainText('Homepage photo updated.');

    await page.goto('/');
    const slider = page.getByRole('region', { name: 'Aliu Mahama Stadium photo gallery' });
    await expect(slider.locator('[data-hero-slide]').first()).toHaveAttribute('data-caption', 'Community athletics festival');
    await expect(slider.getByRole('link', { name: 'Photo by Stadium Office' })).toHaveAttribute(
        'href',
        'https://stadium.example.org/photos/community-track',
    );
    await expect(slider.getByRole('link', { name: 'Stadium media license' })).toHaveAttribute(
        'href',
        'https://stadium.example.org/media-license',
    );
});

test('admin bookings filters, pagination, and mobile table remain usable', async ({ page }, testInfo) => {
    await signInAsAdmin(page);
    await page.goto('/admin/bookings');

    await page.getByRole('button', { name: 'Pending (6)' }).click();
    await expect(page.getByText('Showing 6 of 21 bookings')).toBeVisible();

    await page.getByRole('button', { name: 'All (21)' }).click();
    const search = page.getByPlaceholder('Search booking, org...');
    await search.fill('Tamale Sports Academy');
    await expect(page.getByText('Showing 1 of 21 bookings')).toBeVisible();
    await expect(page.getByText('Tamale Sports Academy', { exact: true })).toBeVisible();

    await search.fill('');
    await expect(page.getByText('Showing 10 of 21 bookings')).toBeVisible();
    await page.locator('button[dusk="nextPage.before"]').click();
    await expect(page.getByText('BK-2207', { exact: true })).toBeVisible();
    await page.locator('button[dusk="nextPage.before"]').click();
    await expect(page.getByText('Showing 1 of 21 bookings')).toBeVisible();
    await expect(page.getByText('BK-2206', { exact: true })).toBeVisible();

    await page.locator('button[dusk="previousPage.before"]').click();
    await page.locator('button[dusk="previousPage.before"]').click();
    await expect(page.getByText('Showing 10 of 21 bookings')).toBeVisible();
    await screenshotAt(page, testInfo, 'admin-bookings-desktop', 1440, 1000);

    await page.setViewportSize({ width: 390, height: 844 });
    await expectNoPageOverflow(page);

    const tableDimensions = await page.locator('.table-responsive').evaluate((table) => ({
        clientWidth: table.clientWidth,
        scrollWidth: table.scrollWidth,
    }));
    expect(tableDimensions.scrollWidth).toBeGreaterThan(tableDimensions.clientWidth);
    await screenshotAt(page, testInfo, 'admin-bookings-mobile', 390, 844);
});

test('admins can create a booking from the bookings page without navigating away', async ({ page }) => {
    await signInAsAdmin(page);
    await page.setViewportSize({ width: 1280, height: 700 });
    await page.goto('/admin/bookings');

    await page.getByRole('button', { name: 'New Booking' }).click();
    await expect(page).toHaveURL(/\/admin\/bookings$/);

    const modal = page.locator('#createBookingModal');
    await expect(modal).toBeVisible();
    await expect(modal.getByRole('button', { name: 'Create booking' })).toBeInViewport();
    await expect(modal.getByRole('button', { name: 'Close' }).last()).toBeInViewport();
    const facilityId = await modal.locator('option:not([disabled]):not([value=""])').first().getAttribute('value');
    await modal.locator('#adminBookingFacility').selectOption(facilityId);

    const futureDate = new Date();
    futureDate.setDate(futureDate.getDate() + 365);
    const dateValue = [
        futureDate.getFullYear(),
        String(futureDate.getMonth() + 1).padStart(2, '0'),
        String(futureDate.getDate()).padStart(2, '0'),
    ].join('-');
    const organisation = `Admin Created Reservation ${Date.now()}`;

    await modal.locator('#adminBookingDate').fill(dateValue);
    await modal.locator('#adminBookingContactName').fill('Admin Coordinator');
    await modal.locator('#adminBookingOrganisation').fill(organisation);
    await modal.locator('#adminBookingContactEmail').fill('admin-coordinator@example.com');
    await modal.getByRole('button', { name: 'Create booking' }).click();

    await expect(modal).toBeHidden();
    await expect(page.getByRole('status')).toContainText('Booking created successfully.');
    await expect(page).toHaveURL(/\/admin\/bookings$/);

    await page.getByPlaceholder('Search booking, org...').fill(organisation);
    const createdBookingRow = page.getByRole('row').filter({ hasText: organisation });
    await expect(createdBookingRow.getByText(organisation, { exact: true })).toBeVisible();
    await expect(createdBookingRow.getByText('Pending', { exact: true })).toBeVisible();
});
