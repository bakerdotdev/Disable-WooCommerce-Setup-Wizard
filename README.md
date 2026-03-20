# Disable WooCommerce Setup Wizard

**Version:** 1.0.0  
**Author:** Josh Baker  
**License:** GPL-2.0-or-later  

A lightweight, no-nonsense WordPress plugin that cleanly and persistently disables the WooCommerce setup wizard, onboarding task lists, and the intrusive wc-admin home screen. It also forces WooCommerce to use the classic "All Products" list view instead of the React-based SPA, streamlining your store management experience.

---

## 🚀 Features

* **Kills the Setup Wizard:** Prevents the automatic redirect to the setup wizard upon WooCommerce activation.
* **Removes Onboarding Nags:** Disables the wc-admin task list, home screen, and remote free extensions suggestions.
* **Forces Classic Product View:** Automatically intercepts attempts to load the modern `wc-admin` products SPA and redirects you safely to the classic WordPress `edit.php?post_type=product` list table.
* **Cleans Up Menus:** Rewrites the WordPress admin sidebar menus so that "Products" links directly to the classic view across all WooCommerce versions.
* **Persists Completed State:** Automatically updates the WooCommerce database options to mark onboarding profiles as `completed` so the nags don't return.
* **Disables Tracking:** Turns off automatic WooCommerce usage tracking by default.
* **Loop Prevention:** Uses intelligent URL tagging and short-lived cookies to ensure reliable redirects without browser loop errors.

---

## 🛠️ Installation

1. Download the plugin file (e.g., `disable-woo-setup-wizard.zip`).
2. Log in to your WordPress Admin dashboard.
3. Go to **Plugins > Add New** and click **Upload Plugin**.
4. Choose the downloaded `.zip` file and click **Install Now**.
5. Click **Activate**.

*Alternatively, you can upload the plugin folder directly to your `/wp-content/plugins/` directory via FTP/SFTP and activate it from the WordPress dashboard.*

---

## 📊 What this Plugin Changes

| Action | Result |
| :--- | :--- |
| **Plugin Activation** | No more forced redirects to `?page=wc-setup`. |
| **WooCommerce Home** | Bypasses the bloated Home/Task List screen entirely. |
| **Product Menus** | Forces all "Products" sidebar links to use the native WP list table. |
| **Database Options** | Fakes a "completed" onboarding profile to keep the database clean of pending task alerts. |

> **Note:** This plugin handles its redirects carefully. It intentionally leaves legitimate classic screens and standard `wc-admin` catalog pages alone unless they trigger an explicit onboarding flow.

---

## 👨‍💻 Under the Hood

This plugin hooks into WordPress and WooCommerce early (`plugins_loaded`, `init`, and `admin_init`) to intercept and disable features before they render. It uses core WooCommerce filters like `woocommerce_admin_features` to strip out the `onboarding`, `tasklist`, and `homescreen` modules at the source.

---

## 📝 License

This project is licensed under the GPL-2.0-or-later License.
