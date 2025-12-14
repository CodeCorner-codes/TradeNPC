# TradeNPC - Plugin de Trading avec NPCs pour PocketMine-MP 5

Plugin permettant de créer des systèmes de trading complets avec des NPCs, facilement personnalisable en jeu.

## Auteur
**CodeCorner | Luuuccasss**  
Site web: https://codecorner.codes/

## Fonctionnalités

- ✅ Système de trading complet avec NPCs
- ✅ Personnalisation facile en jeu via commandes
- ✅ Support de l'économie (LucasEconomy, EconomyAPI)
- ✅ Interface utilisateur moderne avec forms
- ✅ Gestion des cooldowns et vérifications
- ✅ Effets visuels et sonores lors des trades

## Installation

1. Téléchargez le plugin
2. Placez-le dans le dossier `plugins` de votre serveur
3. Redémarrez votre serveur
4. Le plugin créera automatiquement les fichiers de configuration

## Commandes

### Commandes joueur
- `/tradenpc` - Ouvre le menu de trading du NPC le plus proche
- `/tradenpc <npc>` - Ouvre le menu d'un NPC spécifique

### Commandes admin
- `/tradenpcadmin create <nom> [nom_affiché]` - Crée un NPC de trading à votre position
- `/tradenpcadmin delete <npc>` - Supprime un NPC
- `/tradenpcadmin addtrade <npc> <give_item> <give_amount> <receive_item> <receive_amount> [price]` - Ajoute un trade
- `/tradenpcadmin removetrade <npc> <trade_id>` - Supprime un trade
- `/tradenpcadmin list [npc]` - Liste tous les NPCs ou les trades d'un NPC
- `/tradenpcadmin setname <npc> <nom>` - Change le nom d'un NPC
- `/tradenpcadmin reload` - Recharge la configuration

## Utilisation

### Créer un NPC de trading

1. Allez à l'endroit où vous voulez placer le NPC
2. Exécutez: `/tradenpcadmin create merchant1 Marchand`
3. Le NPC est créé à votre position

### Ajouter des trades

Exemple: Échanger 1 diamant contre 5 émeraudes
```
/tradenpcadmin addtrade merchant1 minecraft:diamond 1 minecraft:emerald 5 0
```

Exemple: Échanger 10 blocs de pierre contre 1 diamant avec un prix de 100$
```
/tradenpcadmin addtrade merchant1 minecraft:stone 10 minecraft:diamond 1 100
```

### Utiliser le trading

1. Approchez-vous d'un NPC de trading (ou utilisez `/tradenpc`)
2. Cliquez sur le NPC ou utilisez la commande
3. Sélectionnez un trade dans le menu
4. Confirmez l'échange

## Configuration

Les fichiers de configuration se trouvent dans `plugin_data/TradeNPC/`:

- `config.yml` - Configuration générale et messages
- `trades.yml` - Templates de trades (optionnel)
- `npcs.yml` - Configuration des NPCs et leurs trades

## Permissions

- `tradenpc.use` - Utiliser le système de trading (par défaut: true)
- `tradenpc.admin` - Commandes admin (par défaut: op)
- `tradenpc.create` - Créer des NPCs (par défaut: op)
- `tradenpc.edit` - Modifier les trades (par défaut: op)

## Support

Pour toute question ou problème, visitez: https://codecorner.codes/

## Notes

- Le plugin détecte automatiquement les plugins d'économie disponibles
- Les NPCs sont basés sur la position, pas sur des entités réelles (pour éviter les bugs)
- Les trades sont sauvegardés automatiquement
- Le plugin est compatible avec PocketMine-MP 5.0.0+

