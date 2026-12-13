=== Trust Web Zone Store Actions for WooCommerce ===
Contributors: moniruzzaman191086
Tags: woocommerce, ai, mcp, duplicate order, order tracking
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Safe AI help for WooCommerce: the AI suggests, you approve. Plus duplicate orders and shipment tracking.

== Description ==

**Safe AI help for WooCommerce. The AI suggests, you approve, and every step is on record.**

Many store owners would like an AI assistant to help with daily store work, but do not want it changing orders, stock or coupons on its own. Trust Web Zone Store Actions gives an AI assistant a short list of store actions and puts you in charge of each one.

* **Nothing is on until you turn it on.** Every AI action starts Off, and an action that is Off is hidden from assistants.
* **Ask me first.** Set any action to "Ask me" and the request waits in an Approvals list. Nothing changes until you click Approve.
* **Hard limits.** Cap the largest coupon discount, how long a coupon stays valid, and the largest stock change. Requests above a limit are refused.
* **A full activity log.** Every request is saved with who asked, what was asked, when, the reason the assistant gave, and the result.

You also get two everyday order tools that work with no AI at all.

**Everyday order tools (no AI needed)**

* **Duplicate orders.** Copy an order from the order screen, or many orders at once from Bulk actions on the order list. The copy is always a new pending order. No payment is copied and nothing is marked as paid.
* **Shipment tracking.** Add a carrier and tracking number to any order. Customers see it on their order page and in their order emails. For known carriers the tracking link is filled in for you.

**What an AI assistant can do (each one only if you allow it)**

* Duplicate an order
* Add shipment tracking to an order
* Adjust product stock (a reason is required)
* Create a limited percentage coupon
* Low stock report (read only)
* Sales summary (read only, no customer details)

There are no refund or delete actions.

**How it connects to AI**

WordPress 6.9 added the Abilities API, and the free MCP Adapter plugin lets AI assistants such as Claude use those abilities. This plugin adds its store actions to that system. An assistant can only do what the WordPress user it signs in as is allowed to do, and that user must be able to manage WooCommerce.

The AI actions need WordPress 6.9 or newer and the MCP Adapter plugin. The order tools work on older versions too.

**Privacy**

This plugin does not contact any outside service and does not collect data about visitors. The activity log is stored in your own database. It holds order and product IDs, the reason given, the details of the request (for example a customer email when a coupon is limited to one customer), and the result of each action. Log entries are deleted after the number of days you choose (default 90).

== Installation ==

1. Install and activate WooCommerce.
2. In Plugins > Add New, search for "Trust Web Zone Store Actions", then install and activate it.
3. Go to WooCommerce > TWZ Store Actions. Duplicate orders and shipment tracking are ready to use.
4. Optional, for AI: install the MCP Adapter plugin, create an application password for a shop manager user, connect your AI assistant, then in the Settings tab set only the actions you want to "Ask me" or "Run now".

== Frequently Asked Questions ==

= Does it work without AI? =

Yes. Duplicate orders and shipment tracking work on their own, and the AI actions stay Off unless you switch them on.

= Can the AI change my store without me knowing? =

Only if you set an action to "Run now". Set it to "Ask me" and every request waits in WooCommerce > TWZ Store Actions > Approvals until you approve or reject it. Either way, it is written to the activity log.

= Which AI assistants work with it? =

Any client that can talk to the WordPress MCP Adapter, such as Claude. Check the MCP Adapter documentation for setup.

= Can an assistant refund an order or delete something? =

No. This version has no refund or delete actions.

= Is it compatible with High-Performance Order Storage? =

Yes. The plugin declares compatibility and uses WooCommerce order objects.

= My carrier is not in the list. =

Type the carrier name anyway. The name is saved and shown to the customer; only the automatic link needs a carrier the plugin knows. You can paste the tracking link yourself in the "Tracking link (optional)" field, and that link is always used as you entered it.

Developers can add carriers, change a tracking page or remove one with the `twzsa_carriers` filter. It takes an array of carrier name to link template, where `{number}` stands for the tracking number. An empty template means the carrier is offered as a name only, with no automatic link.

= What happens if I delete the plugin? =

Your settings and the activity log are kept unless you tick "Delete settings and the activity log when the plugin is deleted" before deleting. Shipment tracking saved on orders, and the note that links a duplicate to its original, stay on the orders either way.

== Screenshots ==

1. Overview: what the AI did in the last 7 days and what is waiting for you.
2. Settings: set each AI action to Off, Run now or Ask me. Everything starts Off.
3. Approvals: AI requests wait here with the reason given. Nothing changes until you approve.
4. Activity log: who, what, when and why, for every action.
5. Shipment tracking on the order screen. Customers get a tracking link.
6. Duplicate many orders at once from Bulk actions.
7. Limits the AI cannot go past: coupon discount, coupon days and stock change.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
