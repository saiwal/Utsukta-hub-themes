# Profile Fields

The Profile Fields section decides which fields appear on profiles, and lets you define **custom profile fields** for your hub — extra information beyond the built-in ones.

![Profile fields section with the field lists and custom fields](profile-fields/profile-fields.png)

## Field Lists

| Box | Description |
|-----|-------------|
| **Basic Profile Fields** | Field names shown to every channel |
| **Advanced Profile Fields** | Further fields shown only to channels with the "Advanced profiles" feature enabled |

Click **Submit** to save the lists.

## What Custom Profile Fields Are

Custom fields show up in every user's profile editor and on their profile page. For example:

- "Occupation"
- "Pronouns"
- "Programming languages"
- "Research interests"

They are useful for themed or specialist communities (academic hubs, professional networks, hobbyist groups).

## Adding a Field

Adding a field takes **two steps** — defining it, then listing it.

1. Click **Create Custom Field** in the page header.
2. Fill in:
   - **Field nickname** — the system name (e.g. `occupation`); this is what you list in step 4
   - **Input type** — text, textarea, checkbox or select
   - **Choices** — for a select: one option per line
   - **Field Name** — the label shown on profiles (e.g. "Occupation")
   - **Help text** — optional hint shown under the input
3. Save.
4. Add the field's **nickname** to the **Basic** or **Advanced** list above and click **Submit**.

Step 4 is not optional: a field that isn't in either list stays invisible — no input in the profile editor and nothing on the profile page.

![The Create Custom Field dialog](profile-fields/new.png)

## Editing and Removing Fields

Under **Custom Fields**, click ✏ next to a field to change it, or **Delete** to remove it. Delete acts at once, without asking.

Deleting a field removes its definition; answers users already gave stay in the database but are no longer shown. Also remove its nickname from the lists above.

## User Experience

Once listed, users fill the field in at **Profiles → edit**, under "Additional information". Filled values appear on the channel's profile page and profile card; existing profiles show it blank until filled in.

Values are stored per profile, so a channel with several profiles can give a different answer on each.
