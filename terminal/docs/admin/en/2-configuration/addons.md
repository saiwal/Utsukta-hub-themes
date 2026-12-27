# Addons (Plugins)

The Addons section lists every plugin in the server's addon folder and lets you enable, disable and configure them.

![Addons section listing plugins with their switches](addons/addons.png)

## The Addon List

The count at the top says how many addons were found. Each addon is a card with:

- its **name**, and an **Active** badge when it is running
- a short **description**, the **version** and the **author**
- **Installed** or **Not installed** — whether Hubzilla has ever installed it
- a **switch** to enable or disable it
- a **Settings** button, for active addons that have site-wide options

## Enabling an Addon

Turn its switch on. Hubzilla installs the addon if needed and activates it at once — its features are available to all users. Some addons are also *apps* that each user must then install for themselves.

## Disabling an Addon

Turn the switch off. The addon stops running, but its data and settings stay; turn it on again at any time.

**Disable when:** testing whether a plugin causes a problem, or retiring a feature without losing its data.

> Removing an addon's data is up to the addon. Check its documentation before you delete its folder from the server.

## Addon Settings

Click **Settings** to open the addon's settings form inside its card; save it there. Only one addon's settings are open at a time.

## Installing New Addons

New addons are added on the server, usually with Hubzilla's `util/add_addon_repo` and `util/update_addon_repo` scripts. Reload this page afterwards and turn the new addon on.

The list of active addons is also shown on the **Summary** page.
