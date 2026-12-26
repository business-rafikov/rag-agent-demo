# Desired security for production

**Nothing here is built.** This is the target for a real company with real documents and real users. What exists today: [security.md](security.md). The list is broad, but no list is complete: a threat analysis for the real system comes first.

Priority: **1** = before the first real document or user, **2** = before regular use, **3** = for high protection needs or many users.

## Known gaps of the demo

Found in the present code and settings. Acceptable for invented data on one computer, not for production.

| Gap | Desired | Priority |
|---|---|---|
| Every user can read all documents and records | Rights per document and record, see "Access to data" | 1 |
| Standard database passwords are in `compose.yaml` and used if `.env` sets none | No standard values; the app refuses to start without its own | 1 |
| HTTP only; the session cookie also works without encryption by default | HTTPS only, see "Network" | 1 |
| Behind an HTTPS proxy, all visitors would seem to have one IP address, so the limits per address would hit everybody | Take the address from the known proxy only | 1 |
| The worker reads hostile files, but can also change users, conversations and findings, receives all of `.env` except the AI key, and can reach the internet | Separate database account for reading files, only the settings it needs, no internet | 1 |
| Connections between the containers are not encrypted | TLS, at least as soon as they run on different machines | 2 |
| Base images are fixed by version, not by content | Fix them by digest | 2 |

## Users and login

| Measure | Protects against | Priority |
|---|---|---|
| Central company login (OpenID Connect or SAML); people who leave lose access at once | Forgotten accounts | 1 |
| Second factor, preferably passkeys; mandatory for administrators | Stolen passwords | 1 |
| Roles: auditor, reviewer, administrator, operator. The administrator does not automatically read documents | Too many rights | 1 |
| Lock or delay per account as well as per address, and a check against known leaked passwords | Guessing of passwords | 1 |
| Short sessions, a list of own sessions, a new login before exports and changes of rights | Stolen sessions | 2 |
| Regular review of all rights; temporary rights that end by themselves | Rights that are no longer needed | 2 |
| Emergency account, stored offline, with an alarm when used | Failure of the central login | 2 |

## Access to data

| Measure | Protects against | Priority |
|---|---|---|
| Rights checked in the backend for every document, passage, record, citation, file and export | Users seeing foreign data | 1 |
| The same rights **inside** vector and keyword search and in the agent's SQL views, before the model sees anything. Never "the model should not mention it" | The agent as a way around the rights | 1 |
| Personal data left out or masked unless the task needs it: passport and bank numbers, health, private addresses | Unnecessary exposure of workers | 1 |
| Whistleblowers and witnesses hidden from everybody without a special right | Retaliation | 1 |
| Separate data per audit or client: own database, keys and storage | One mistake exposing everything | 2 |
| Embeddings, extracted text, logs and backups protected like the originals; text can partly be recovered from embeddings | Leaks through copies | 1 |
| Limits and alarms for mass reading and exports; watermark with user and time | Insiders copying the archive | 2 |

## Attacks through text (prompt injection)

No known method recognises every attack. The first four measures limit the damage and matter more than the filters after them.

| Measure | Protects against | Priority |
|---|---|---|
| The agent acts only with the rights of the user who asks, and read-only | Damage by a deceived model | 1 |
| Every action with an effect is confirmed by a person who sees exactly what will happen | Actions ordered by a document | 1 |
| The agent never has all three: private data, foreign text and a way to send data out | Data theft through the model | 1 |
| No links or images from answers are loaded automatically; no web access for the agent | Data hidden in a URL | 1 |
| Reading and deciding separated: a model without tools reads foreign text and returns only fixed fields; another model, which never sees that text, chooses the tools | Orders in documents | 3 |
| Origin of every text recorded, with stricter rules after untrusted text was read | Orders in documents | 3 |
| A trained detector at import and before the answer, in all languages, in addition to the word list. Suspicious files go to a person | Unusual wording | 2 |
| Text a person cannot see is found: white or tiny letters, text outside the page, metadata, difference between the text layer and the visible page (by OCR) | Hidden orders and falsified content | 2 |
| Company database checked like documents, because its text fields can contain orders too | Orders in records | 2 |
| An independent second check of important answers against the sources, and a hint when sources disagree or few were read | Wrong or incomplete answers with real quotes | 2 |
| Repeated attack tests with new examples in every language, as a condition for each release | Protection that gets worse unnoticed | 2 |

## Documents and import

| Measure | Protects against | Priority |
|---|---|---|
| Virus scan and check of the real file type; macros, scripts and embedded files removed or refused | Malware | 1 |
| Each file opened in its own short-lived sandbox, without network, with limits for memory, processor and time | Faults in PDF, Office and OCR programs | 1 |
| Originals stored unchangeable, with hash, source, time and person (chain of custody) | Falsified evidence | 1 |
| Only named people or systems may add documents; approval for new sources | Planted documents (data poisoning) | 1 |
| Digital signatures of e-mails and e-invoices checked and shown | Forged senders | 2 |
| Sudden changes reported: many new files, replaced versions, one file that appears in very many answers | Manipulated search results | 3 |
| Original files offered as a harmless picture or from a separate address | Attacks on the auditor's browser | 2 |

## AI model and provider

| Measure | Protects against | Priority |
|---|---|---|
| Contract with the provider: data processing, no training with the data, place of processing, short or no storage | Loss of control over data | 1 |
| Decision which data may leave the company at all; a local model for the rest | Secrets at a third party | 1 |
| Own key per environment, short-lived where possible, and spending limits at the provider | Stolen key, cost | 1 |
| Model version fixed. Every change of model, prompt or tool passes the quality and attack tests first | Changed behaviour | 2 |
| Local models only from trusted sources, checked by hash, in a format that cannot run code | Manipulated model | 2 |
| Prompts treated as public: no secret and no access rule in them | Prompt read out by a user | 1 |
| A plan for a failure: second provider or a mode without AI | Outage | 3 |

## Records of what happened

| Measure | Protects against | Priority |
|---|---|---|
| Log of logins, opened documents, questions, exports, decisions and changes of rights | Misuse without a trace | 1 |
| Log sent to a separate system that the app and its administrators cannot change | Removed traces | 1 |
| Every decision on a finding keeps its history. Today a new status replaces the old one | Altered audit results | 1 |
| Second person for approving serious findings and for deleting (four eyes) | Bribery, mistakes | 2 |
| No passwords, keys or unnecessary document text in logs; fixed time until deletion | Leaks through logs | 1 |
| Alarms: failed logins, refused access, unusual cost, many warnings about hidden orders, new administrator | Attacks noticed too late | 2 |

## Network and servers

| Measure | Protects against | Priority |
|---|---|---|
| HTTPS with automatic certificates, HSTS and secure cookies | Reading and changing of traffic | 1 |
| Reachable only through the company network or VPN, if no public access is needed | Most attacks from the internet | 1 |
| Outgoing connections blocked, except to the AI provider and update sources | Data theft, reloaded malware | 1 |
| Database, models and worker in separate networks; each service reaches only what it needs | Spread after a break-in | 2 |
| Web application firewall and protection against overload | Automated attacks | 2 |
| Containers with read-only file systems, without root, with system call filters and limits for memory and processor | Break-out from a container | 2 |
| Hardened, automatically updated servers; administration only with keys and a second factor | Known faults | 1 |
| Stricter content policy without `unsafe-inline` for styles | Injected content | 3 |

## Secrets and encryption

| Measure | Protects against | Priority |
|---|---|---|
| Secrets in a vault instead of `.env`, with access per service and regular change | Leaked passwords and keys | 1 |
| Encrypted disks, databases and backups; keys stored elsewhere | Stolen media | 1 |
| Especially sensitive fields also encrypted by the app | Stolen database | 2 |
| A tested procedure for changing every key at once | Slow reaction to a leak | 2 |

## Development and supply chain

| Measure | Protects against | Priority |
|---|---|---|
| `main` protected by GitHub itself: no direct push, required review and checks. The present rule is only written down | Unreviewed changes | 1 |
| Automatic search for secrets, faulty dependencies and insecure code in every change | Known faults | 1 |
| Updates of dependencies proposed automatically, after a short waiting time for new versions | Outdated or manipulated packages | 2 |
| Inventory of all components (SBOM), signed images, build from checked sources only | Manipulated build | 2 |
| Separate systems for development, test and production; real data never in development | Leaks through test systems | 1 |
| Small workflow rights; actions fixed by commit; no long-lived cloud keys in GitHub | Misuse of the build system | 2 |

## Backup and operation

| Measure | Protects against | Priority |
|---|---|---|
| Daily encrypted backups in another place, one of them unchangeable | Ransomware, mistakes | 1 |
| Restoring tested regularly, with a fixed longest outage and data loss | Backups that do not work | 1 |
| Emergency plan: who decides, how to switch off AI and access, how to preserve evidence, whom to inform and by when | Chaos after an attack | 1 |
| Limits per department and forecasts of cost, in addition to the present budgets | Cost, exhausted budget as an attack | 3 |

## Law and organisation

To be decided with a lawyer and the data protection officer of the country concerned.

| Measure | Reason | Priority |
|---|---|---|
| Legal basis, data protection impact assessment, information for employees and, where required, agreement of the works council | The system analyses pay, working time and conduct of people | 1 |
| Classification under AI law, for example the EU AI Act | Duties depend on the use | 1 |
| No automatic decision about a person; every finding is a "possible violation" until a person has checked the evidence | Wrong accusations | 1 |
| Rules for deletion, access requests and legal holds, applied to embeddings, logs and backups too | Data kept too long or deleted too early | 1 |
| Regular check whether results are worse for some languages or nationalities | Discrimination | 2 |
| Training of users: limits of the AI, hidden orders, reporting of problems | Blind trust | 2 |
| Penetration test by an independent company, including attacks on the AI, before the start and yearly | Faults that the builders do not see | 1 |
| Public contact for reporting faults (`security.txt`) | Unreported faults | 3 |

## Suggested order

1. Threat analysis and legal questions; decide which data may go to an AI provider.
2. Close the known gaps, then all measures with priority 1.
3. Independent penetration test, and correct what it finds.
4. Trial with few users and little data, then priority 2.
5. Priority 3 according to the threat analysis.

Useful frameworks: OWASP Top 10 for LLM Applications, OWASP ASVS, NIST AI Risk Management Framework, MITRE ATLAS, ISO/IEC 27001 and 42001.
