<?php

// DASHBOARD GUIDE - CONTENT SOURCE
// One file feeds the popup AND the printable/PDF guide. Add a feature = add one item here.
// Keep the English short; the Hindi body is written in Roman Hindi.

return [
    'sections' => [
        [
            'icon' => '🏠',
            'title_en' => 'Dashboard',
            'title_hi' => 'डैशबोर्ड',
            'body_en' => 'Your day at a glance. "What needs you today" lists late rent (with a WhatsApp Remind button), tenants on notice, lock-ins ending soon, and pending KYC, police verification, complaints and leads. Each PG has its own card; tap any number to open it.',
            'body_hi' => 'Aapka poora din ek nazar mein. "What needs you today" mein late rent (WhatsApp Remind button ke saath), notice par tenants, khatam hote lock-in, aur pending KYC, police verification, complaints aur leads dikhte hain. Har PG ka apna card hai; kisi bhi number par tap karo to wahi list khulti hai.',
        ],
        [
            'icon' => '📊',
            'title_en' => 'PG Analytics',
            'title_hi' => 'पीजी एनालिटिक्स',
            'body_en' => 'Monthly revenue (collected vs billed), revenue of every PG, how rent was paid, beds filled, move-ins and move-outs, leads and credits. Pick one PG or all, and 1 to 12 months.',
            'body_hi' => 'Mahine ki kamai (collected vs billed), har PG ki kamai, rent kaise aaya, beds filled, aane-jaane wale tenants, leads aur credits. Ek PG ya sab chuno, aur 1 se 12 mahine.',
        ],
        [
            'icon' => '🏠',
            'title_en' => 'Properties',
            'title_hi' => 'प्रॉपर्टी',
            'body_en' => 'List a new PG with photos, price, amenities and location. This is what people see on the Pizi website. Edit it anytime.',
            'body_hi' => 'Naya PG photos, price, amenities aur location ke saath list karo. Yehi Pizi website par logon ko dikhta hai. Listing kabhi bhi edit kar sakte ho.',
        ],
        [
            'icon' => '🛏️',
            'title_en' => 'Rooms & Beds',
            'title_hi' => 'रूम्स एंड बेड्स',
            'body_en' => 'Add rooms with amenities, create beds automatically, and see which beds are filled or vacant. Deleted a room by mistake? Restore it from Trash within 30 days.',
            'body_hi' => 'Amenities ke saath rooms banao, beds apne aap ban jaate hain, aur dekho kaun se beds filled ya vacant hain. Room galti se delete ho gaya? 30 din ke andar Trash se wapas laao.',
        ],
        [
            'icon' => '👥',
            'title_en' => 'My Tenants',
            'title_hi' => 'माय टेनेंट्स',
            'body_en' => 'Add a tenant in one form: photo, KYC, deposit, advance rent, lock-in, notice period and signatures. Download a full details PDF anytime. A tenant who leaves before the lock-in ends does not get the deposit back.',
            'body_hi' => 'Ek hi form mein tenant add karo: photo, KYC, deposit, advance rent, lock-in, notice period aur signatures. Poori details ki PDF kabhi bhi download karo. Lock-in khatam hone se pehle jaane wale tenant ko deposit wapas nahi milta.',
        ],
        [
            'icon' => '💰',
            'title_en' => 'Rent Collection',
            'title_hi' => 'रेंट कलेक्शन',
            'body_en' => 'Bills are made automatically every month. Record cash or UPI payments, send a WhatsApp reminder to late tenants, and see what is still pending. Online payments are handled by Pizi.',
            'body_hi' => 'Bills har mahine apne aap ban jaate hain. Cash ya UPI payment record karo, late tenants ko WhatsApp reminder bhejo, aur dekho kitna baaki hai. Online payments Pizi sambhalta hai.',
        ],
        [
            'icon' => '📢',
            'title_en' => 'Tenant Notices',
            'title_hi' => 'टेनेंट नोटिस',
            'body_en' => 'Post a notice, urgent alert, food menu or house rule for one PG or all your PGs. Old rent bills are kept in Bill Archive.',
            'body_hi' => 'Ek PG ya apne saare PGs ke liye notice, urgent alert, food menu ya house rule daalo. Purane rent bills Bill Archive mein rehte hain.',
        ],
        [
            'icon' => '🛠️',
            'title_en' => 'Complaints',
            'title_hi' => 'कंप्लेंट्स',
            'body_en' => 'Tenants raise issues here. Mark each one In Progress or Resolved as you handle it.',
            'body_hi' => 'Tenants apni problems yahan raise karte hain. Handle karte jao aur "In Progress" ya "Resolved" mark karo.',
        ],
        [
            'icon' => '📄',
            'title_en' => 'Agreements',
            'title_hi' => 'एग्रीमेंट्स',
            'body_en' => 'Rental agreements are signed by tenants with Aadhaar OTP. Legally valid, no paperwork.',
            'body_hi' => 'Rental agreement tenant Aadhaar OTP se sign karta hai. Legally valid, kaagzi kaam nahi.',
        ],
        [
            'icon' => '⚡',
            'title_en' => 'Electricity',
            'title_hi' => 'इलेक्ट्रिसिटी',
            'body_en' => 'Connect your Frontier meters to see the power use of each room. You type your own meter login; Pizi never asks for it.',
            'body_hi' => 'Apne Frontier meters jodo aur har room ki bijli ka use dekho. Meter ka login aap khud daalte ho; Pizi kabhi nahi maangta.',
        ],
        [
            'icon' => '🎯',
            'title_en' => 'Leads',
            'title_hi' => 'लीड्स',
            'body_en' => 'People looking for a PG like yours. Unlock a lead with credits to see the contact and call them. "You can unlock now" and "Hot matches" show the best ones first.',
            'body_hi' => 'Aapki jaisi PG dhundhne wale log. Credits se lead unlock karo, contact dekho aur call karo. "You can unlock now" aur "Hot matches" sabse achhi leads pehle dikhate hain.',
        ],
        [
            'icon' => '💳',
            'title_en' => 'Wallets & Credits',
            'title_hi' => 'वॉलेट और क्रेडिट्स',
            'body_en' => 'Lead Wallet credits unlock leads; Bed Wallet is for bed plans. Buy more from Buy Credits (secure Razorpay). Invoices are in My Invoices.',
            'body_hi' => 'Lead Wallet ke credits leads unlock karte hain; Bed Wallet bed plans ke liye hai. Buy Credits se aur kharido (Razorpay, secure). Invoices My Invoices mein hain.',
        ],
        [
            'icon' => '👤',
            'title_en' => 'PG Managers',
            'title_hi' => 'पीजी मैनेजर्स',
            'body_en' => 'Give a staff member limited access, for example only Tenants and Rooms and not the wallet.',
            'body_hi' => 'Staff ko limited access do, jaise sirf Tenants aur Rooms, wallet nahi.',
        ],
        [
            'icon' => '🔎',
            'title_en' => 'Search menu',
            'title_hi' => 'सर्च मेनू',
            'body_en' => 'Type in the search box above the side menu to jump to any page. Logout is always at the bottom of the menu.',
            'body_hi' => 'Side menu ke upar search box mein likho aur seedha kisi bhi page par jao. Logout hamesha menu ke sabse niche hai.',
        ],
    ],
];
