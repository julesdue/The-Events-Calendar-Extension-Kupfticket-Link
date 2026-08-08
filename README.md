# The Events Calendar Extension: Kupfticket Link Button

## WordPress Plugin Add-on
A custom extension for [The Events Calendar](https://theeventscalendar.com/) plugin for WordPress.

## Functionality
- Adds a repeatable, sortable list of [Kupfticket ticket links](http://kupfticket.com/)  to each event, each with its own optional custom button label.
- Renders every entry as a button on the event's frontend detail page, at the top of the details section before everything else.
- Optionally shows a "Ticketübersicht" (ticket overview) link pointing to a configurable overview URL (defaults to `https://alpinale.at/tickets`).
- Ticket options can be reordered via drag-and-drop and removed individually in the event editor.

## Requirements
- [The Events Calendar](https://theeventscalendar.com/) plugin, version 4.6 or later.
- WordPress 5.0 or later, PHP 7.0 or later.

## Usage
1. Edit an event and find the **Kupfticket Links** meta box.
2. Add one or more ticket options, each with an optional button label and a Kupfticket URL.
3. Drag entries by the handle to reorder them, or remove an entry with its trash icon.
4. Optionally enable "Show Link to ticket overview" and set the overview URL.
5. Update/publish the event — the buttons appear on the frontend event page.

## Screenshots

### Frontend
![Frontend screenshot](screenshots/screenshot_frontend.png)

### Event editor backend section
![Backend screenshot](screenshots/screenshot_backend.png)
