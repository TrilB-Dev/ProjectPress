import { test, expect } from '@playwright/test';

test.beforeEach(async ({ page }) => {
  await page.goto('/wp-admin/admin.php?page=projectpress');
});

test('loads the ProjectPress dashboard', async ({ page }) => {
  await expect(page).toHaveURL(/wp-admin/);
  await expect(page.getByText('ProjectPress', { exact: true }).first()).toBeVisible();
  await expect(page.getByRole('heading', { level: 1 })).toContainText(/ProjectPress|Dashboard/i);
});

test('loads the project manager', async ({ page }) => {
  await page.goto('/wp-admin/admin.php?page=projectpress&group=project-manager&tab=projects');

  await expect(page.getByRole('heading', { name: 'Project Manager', exact: true })).toBeVisible();
  await expect(page.getByText('0 projects found.', { exact: true })).toBeVisible();
  await expect(page.getByRole('link', { name: 'New Project', exact: true })).toBeVisible();
});

test('loads core settings pages', async ({ page }) => {
  await page.goto('/wp-admin/admin.php?page=projectpress&group=settings&tab=general');

  await expect(page.getByRole('heading', { name: 'Settings', exact: true })).toBeVisible();
  await expect(page.getByText('General', { exact: true }).first()).toBeVisible();

  await page.goto('/wp-admin/admin.php?page=projectpress&group=settings&tab=projects');
  await expect(page.getByText(/Project Creation Defaults|Project Defaults/i).first()).toBeVisible();
});

test('loads the plugin settings page and GitHub plugin card', async ({ page }) => {
  await page.goto('/wp-admin/admin.php?page=projectpress&group=settings&tab=plugins');

  await expect(page.getByText('GitHub', { exact: true }).first()).toBeVisible();
});

test('shows SPDX plugin settings and workspace controls', async ({ page }) => {
  await page.goto('/wp-admin/admin.php?page=projectpress&group=settings&tab=plugins');
  await expect(page.getByText('SPDX', { exact: true }).first()).toBeVisible();

  await page.goto('/wp-admin/admin.php?page=projectpress&group=project-manager&tab=new');
  await expect(page.getByLabel('Name', { exact: true })).toBeVisible();
  await expect(page.getByRole('button', { name: /Create Project|Save Project/i }).first()).toBeVisible();
});
