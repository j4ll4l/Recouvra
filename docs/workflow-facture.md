# Cycle de vie d'une facture

Généré avec `bin/console workflow:dump invoice --dump-format=mermaid`.

```mermaid
graph LR
place0(["draft"])
place1(("issued"))
place2(("overdue"))
place3(("reminded"))
place4(("paid"))
place5(("disputed"))
place6(("written_off"))
place0-->|"issue"|place1
place1-->|"become_overdue"|place2
place2-->|"remind"|place3
place3-->|"remind"|place3
place1-->|"pay"|place4
place2-->|"pay"|place4
place3-->|"pay"|place4
place5-->|"pay"|place4
place1-->|"dispute"|place5
place2-->|"dispute"|place5
place3-->|"dispute"|place5
place5-->|"resolve_dispute"|place2
place2-->|"write_off"|place6
place3-->|"write_off"|place6
place5-->|"write_off"|place6
```