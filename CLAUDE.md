# CLAUDE.md — Ulazna tačka za Claude Code

@AGENTS.md

Gornji import sadrži zajednička pravila rada za sve AI agente na ovom projektu (Inventura App). Ta pravila se ne dupliraju ovdje — primjenjuju se u cijelosti.

## Prije implementacije, obavezno pročitati

1. `docs/PROJECT_SPECIFICATION.md` — poslovna pravila i opseg MVP-a.
2. `docs/PROJECT_ROADMAP.md` — plan razvoja do v1.0 i trenutna faza.
3. `docs/PROJECT_STATUS.md` — stvarno trenutno stanje projekta (najsvježiji operativni dokument).
4. `docs/DECISION_LOG.md` — usvojene odluke, da se iste rasprave ne vode ponovo.
5. Relevantne dokumente iz `docs/phases/` — implementacijski plan i verifikacijski izvještaji za fazu/podfazu na kojoj se trenutno radi.

Ako je bilo šta od ovoga nejasno, zastarjelo ili u suprotnosti sa stvarnim stanjem koda — stati i prijaviti konflikt prije pisanja koda (vidi AGENTS.md §2).

## Specifično za ovaj projekat

- Projekat ima stvarnu produkcijsku MySQL bazu sa realnim poslovnim podacima (vidi `docs/PROJECT_STATUS.md` za trenutne brojeve). Bash klasifikator u ovoj sesiji blokira direktne akcije nad tom bazom — kad je potrebna akcija nad stvarnom bazom, dati korisniku tačnu komandu da je pokrene sam putem `!` prefiksa.
- Jezik komunikacije i dokumentacije na ovom projektu je bosanski, uz zadržavanje standardnih engleskih tehničkih termina.
- Projekat prati striktan, eksplicitno dokumentovan razvojni proces (AGENTS.md §8) koji je dosljedno korišten kroz Phase 00 i Phase 01 — nastaviti isti obrazac, ne pojednostavljivati ga.
