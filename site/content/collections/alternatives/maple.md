---
id: 25cc0e70-0c63-4677-8591-44daab9029da
blueprint: alternative
title: 'A Maple alternative for your family'
name: Maple
description: "Maple closes on December 31, 2026. SunnyHome is a free, open-source home for your family's calendars, lists, recipes and chores. Here's how it compares and how to move over."
headline: "A new home for your family's plans"
lead: 'Shared calendars, lists, recipes and chores in one place, for the whole family. Free for every household, no ads, and open source.'
closing: 'Maple closes on December 31, 2026. After that, accounts close and all data is deleted permanently, so anything you want to keep needs a new home first.'
move_eyebrow: 'Switching from Maple'
move_heading: 'Move your family over before December 31'
move_lead: "Most families can be set up in an afternoon. Start with whatever you'd miss most."
move_note: "Maple hasn't published an export tool, so there's no one-click import. Here's what carries over on its own and what needs copying by hand."
move_steps:
  -
    title: 'Create your household'
    body: 'Sign up, name your household, and invite the rest of the family. Everyone gets their own login.'
    link_label: 'Get started'
    link_url: /register
  -
    title: 'Subscribe to your calendars'
    body: "Events from Google, Apple or Outlook are still in those calendars. Add each one's iCal link and they show up side by side."
    tag: 'Nothing to copy'
    link_label: 'Find your iCal link'
    link_url: '/docs/users/kiosk/calendar-feeds#get-your-calendar-url'
  -
    title: 'Bring recipes back by link'
    body: "Copy each recipe's original web link from Maple and paste it into the recipe import. Ingredients and steps come with it."
    tag: 'A link at a time'
    link_label: 'How recipe import works'
    link_url: '/docs/users/recipes#import-from-a-website'
  -
    title: 'Copy what only lived in Maple'
    body: 'Events, lists, tasks and meal plans that were only in Maple need copying by hand. Chores work well as routines.'
    tag: 'By hand'
    link_label: 'Set up a routine'
    link_url: '/docs/users/routines#create-a-routine-in-the-main-app'
comparison_heading: 'Maple and SunnyHome, feature by feature'
comparison_as_of: 'As of December 2026'
comparison_everyday:
  -
    feature: Price
    them_mark: 'yes'
    them_text: 'Free, plus a Maple+ subscription for more features'
    us_mark: 'yes'
    us_text: 'Free for every household, paid for by sponsors'
  -
    feature: 'Shared calendar'
    them_mark: 'yes'
    them_text: 'Two-way sync with Google, Apple, Outlook and TeamSnap'
    us_mark: part
    us_text: 'Shows Google, Proton or any iCal feed side by side. Read-only'
  -
    feature: 'Email to events'
    them_mark: 'yes'
    them_text: 'An AI that turns emails into events and to-dos, plus a shared family inbox'
    us_mark: part
    us_text: 'No inbox. You can connect your own AI assistant, like Claude, to add things to lists, recipes and routines. Optional, and off unless you connect it'
  -
    feature: 'Shopping and to-do lists'
    them_mark: 'yes'
    them_text: 'Shopping and to-do lists'
    us_mark: 'yes'
    us_text: 'Shopping, to-do and wish lists'
  -
    feature: Recipes
    them_mark: 'yes'
    them_text: 'Import from websites'
    us_mark: 'yes'
    us_text: 'Import from websites, remix into your own version, share a link'
  -
    feature: 'Meal planning'
    them_mark: 'yes'
    them_text: 'Meal plans, with Instacart ordering'
    us_mark: 'no'
    us_text: "Not built yet. It's planned, on the roadmap"
  -
    feature: Chores
    them_mark: 'yes'
    them_text: 'Tasks and a chore tracker'
    us_mark: 'yes'
    us_text: 'Routines and chore charts that reset daily, on chosen weekdays or monthly'
  -
    feature: Apps
    them_mark: 'yes'
    them_text: 'iPhone, Android and web'
    us_mark: part
    us_text: 'Web, iPhone and a wall kiosk. Android is coming'
comparison_gains:
  -
    feature: 'Home inventory with QR labels'
    them_mark: 'no'
    them_text: 'No'
    us_mark: 'yes'
    us_text: 'Map rooms and bins, print QR labels, find anything'
  -
    feature: 'Wall display on a spare tablet'
    them_mark: 'no'
    them_text: 'No'
    us_mark: 'yes'
    us_text: 'Turn a spare tablet into a family kiosk'
  -
    feature: 'Open source and self-hostable'
    them_mark: 'no'
    them_text: 'No'
    us_mark: 'yes'
    us_text: 'MIT licensed. Run your own copy if you like'
comparison_give_up: 'email to events and a family inbox, two-way calendar sync, and meal planning with groceries.'
better_heading: 'Where Maple was better'
better_lead: "Maple did some things SunnyHome doesn't. If these were the reason your family used it, you should know before you switch."
better_cards:
  -
    icon: envelope-open
    title: 'Email to events, and a family inbox'
    body: "Maple's AI read school and club emails and turned them into events and to-dos, with a shared inbox for the whole family."
    instead: "no inbox. If you'd like, you can connect your own AI assistant, like Claude, to add things for you. It's optional and off by default."
  -
    icon: arrows-right-left
    title: 'Two-way calendar sync'
    body: 'Maple could add and edit events in Google, Apple and Outlook calendars, and it synced with TeamSnap for sports schedules.'
    instead: 'calendars are read-only. Add events where they live, and they show up here.'
  -
    icon: shopping-cart
    title: 'Meal planning tied to groceries'
    body: "Plan the week's dinners in Maple and the ingredients went straight to a grocery list, with Instacart ordering."
    instead: 'recipes and shopping lists, but no meal planner yet.'
note_heading: 'I know how much is in there'
note_paragraphs:
  - "I built SunnyHome for my own family, and we still use it every day: my partner's morning routine, my dad's garage, what's for dinner. So I know what it means when the app holding all of that goes away. Years of birthdays, lists and recipes don't feel like \"data\" when they're yours."
  - "If you're moving from Maple, I'd love to help. If something your family relied on is missing, open an issue and tell me about it. That's how most of SunnyHome got built."
faq:
  -
    question: 'Is it really free?'
    answer: 'Yes, for every household, with no paid tier and no feature held back. SunnyHome is paid for by sponsors, a bit like public radio. You can see exactly what it costs to run on the Costs page.'
  -
    question: 'Can my whole family use it?'
    answer: 'Yes. Invite everyone in your household, each with their own login. If you help run more than one home, you can switch between households.'
  -
    question: 'Is my data safe? Do you sell it?'
    answer: "Your data is never sold, and there are no ads. Because the code is open, you can read exactly how your family's information is stored and handled."
  -
    question: 'Do I have to use AI?'
    answer: "No. SunnyHome works fully without AI, and nothing in your household is sent to an AI company. Connecting an assistant like Claude is something you choose to do, and you can disconnect it any time. The only built-in smart feature is on iPhone: when you add many things at once by photo, it can suggest names using Apple's on-device model. It's off unless you turn it on, photos stay on your iPhone for identification, and you can change any name."
  -
    question: 'What if SunnyHome shuts down too?'
    answer: "It's open source under the MIT license, so you can always run your own copy on your own server. Your family's plans don't depend on one company staying around."
final_heading: "Give your family's plans a new home"
final_lead: 'Set up your household in a minute, then invite everyone else. Plenty of time before December 31.'
---
