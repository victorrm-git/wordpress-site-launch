# 4. Email

- **Priority:** High. Without it, form messages get lost.
- **Who acts:** the user, in the hosting panel and wp-admin. Claude guides.
- **Done when:** a test from the plugin and another from the site's form reach the inbox.

## Step 1. Create the mailbox
1. Create **one mailbox** with a person's name (`name@domain`) to write to suppliers and clients: it is more trustworthy than `info@`.
2. Create `info@` as an **alias or forwarder** to that mailbox, for the site and the legal pages. It does not need a second mailbox.

Email starts arriving once the domain finishes connecting.

## Step 2. Keep the form out of spam
1. Install **WP Mail SMTP** and connect it to the domain mailbox (the hosting's SMTP).
2. Check that the domain has SPF, DKIM and DMARC (hosting usually creates them when email is activated).
3. Send a test from the plugin and another from the site's form.
