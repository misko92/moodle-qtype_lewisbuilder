# Lewis structure question type (qtype_lewisbuilder)

A Moodle question type where students build a Lewis (dot) structure by tapping: atoms, bonds, lone pairs and charges. It is graded automatically, and works with a finger, a mouse or the keyboard.

## Writing a question

One structure per line; each student gets one line at random: the formula, `=`, and the structure as SMILES.

```
H2O = O
CO2 = O=C=O | two double bonds
NO3^- = [O-][N+](=O)[O-]
```

`{formula}` in the question text shows the formula, `{note}` in the general feedback shows the text after `|`. Rings are not supported.

Settings: formal charges must be shown (off), show the electron count (off; a running total of what is drawn, for practice), show hints (on).

## Grading

- The wrong atoms, or atoms connected in the wrong arrangement, get no credit.
- Otherwise these count the same: the arrangement, the bonds, the lone pairs, the charge (ions) and the formal charges (if they must be shown).
- Equivalent resonance structures are always accepted. Structures that are not equivalent can be accepted with `or`.
- Positions and angles on the board do not count.

Hints after an attempt name the problem (electron count, octets, arrangement, charge) without giving the structure.

## Tests

`php tests/run_standalone.php` (no Moodle needed), PHPUnit `qtype_lewisbuilder_testsuite`, Behat `@qtype_lewisbuilder`.

## License

GNU GPL v3 or later.

## Organic compounds

Since 0.3.0 the setting "What students do" has two more choices:

- **Build the structure from the name.** Tapping an atom attaches another one to it, and the hydrogen atoms fill in by themselves.
- **Type the name of the structure.** Old and new number styles (2-butanol, butan-2-ol) are both right. For a wrong name the
  feedback draws the compound that the typed name belongs to.

The key is only the name, one compound per line: `2-methylbutane | note`, or `propanone or acetone` to accept a common name too.
The form says so when the name in the key is not the IUPAC name. Both kinds are all or nothing.

Chains and single rings of up to 10 carbon atoms work, with alkyl branches, halogens, double and triple bonds, alcohols,
aldehydes, ketones, carboxylic acids, esters, ethers and amines. Benzene rings and cis/trans are not checked.
