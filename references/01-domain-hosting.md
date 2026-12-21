# 1. Domain and hosting

- **Priority:** Critical. DNS takes hours to propagate, so start here.
- **Who acts:** the user, in the hosting panel and at the registrar. Claude guides one screen at a time.
- **Done when:** the domain shows as connected in the hosting panel.

## Step 1. Choose the plan
- First check whether the user **already has a plan** with room for another site (many business plans allow several). Upgrading usually costs less than buying a second plan.
- Minimum useful plan: several sites, email included and free SSL. For phase 9 it also needs SSH access.
- Watch the renewal price: discounts usually require paying years in advance and renew at a much higher rate. Included email is sometimes free only for the first year.

## Step 2. Check what the domain already runs
Before changing nameservers, make sure the domain has no email or other services set up at the registrar. They would stop working. If it has, copy those DNS records to the hosting panel first.

## Step 3. Point the nameservers
1. Hosting: add website > existing domain. The panel shows its nameservers (Hostinger usually gives two like `*.dns-parking.com`).
2. Registrar: DNS servers > **Custom** > paste both nameservers > save.
3. Back in the hosting panel, confirm that the nameservers were updated. Propagation takes from minutes to a few hours.

While it propagates, DNS records (verification TXT, MX) go in the **hosting panel**, not at the registrar. If the hosting asks for a TXT record to verify email, it is easiest to wait: once the domain connects, it verifies itself.

## Optional. Transfer the domain
**It is not needed.** Changing the nameservers is enough to manage web, email and DNS from the hosting panel. If the user still wants it: it takes up to 7 days, the domain must be unlocked and it needs the authorization code (Auth-code/EPP). It usually adds a year to the expiry date. Do it with DNS already pointing to the hosting, to avoid downtime.
