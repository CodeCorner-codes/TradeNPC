<?php

namespace TradeNPC\Commands;

use TradeNPC\TradeNPC;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class TradeAdminCommand extends Command {

    private TradeNPC $plugin;

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
        parent::__construct("tradenpcadmin", "Commandes admin pour TradeNPC", "/tradenpcadmin <create|delete|addtrade|removetrade|list|reload|setname|setskin>");
        $this->setPermission("tradenpc.admin");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): bool {
        if (!$sender->hasPermission("tradenpc.admin")) {
            $sender->sendMessage($this->plugin->getMessage("admin_no_permission"));
            return false;
        }

        if (empty($args)) {
            $this->sendHelp($sender);
            return false;
        }

        $subCommand = strtolower($args[0]);

        switch ($subCommand) {
            case "create":
                return $this->handleCreate($sender, $args);
            case "delete":
                return $this->handleDelete($sender, $args);
            case "addtrade":
                return $this->handleAddTrade($sender, $args);
            case "removetrade":
                return $this->handleRemoveTrade($sender, $args);
            case "list":
                return $this->handleList($sender, $args);
            case "reload":
                return $this->handleReload($sender);
            case "setname":
                return $this->handleSetName($sender, $args);
            case "setskin":
                return $this->handleSetSkin($sender, $args);
            case "spawn":
                return $this->handleSpawn($sender, $args);
            default:
                $this->sendHelp($sender);
                return false;
        }
    }

    private function sendHelp(CommandSender $sender): void {
        $messages = [
            $this->plugin->getMessage("admin_help_title"),
            $this->plugin->getMessage("admin_help_create"),
            $this->plugin->getMessage("admin_help_delete"),
            $this->plugin->getMessage("admin_help_addtrade"),
            $this->plugin->getMessage("admin_help_removetrade"),
            $this->plugin->getMessage("admin_help_list"),
            $this->plugin->getMessage("admin_help_reload"),
            $this->plugin->getMessage("admin_help_setname"),
            "/tradenpcadmin setskin <npc> <skin_type> - Change le skin d'un NPC",
            "/tradenpcadmin spawn <npc> - Respawne un NPC"
        ];

        foreach ($messages as $message) {
            $sender->sendMessage($message);
        }
    }

    private function handleCreate(CommandSender $sender, array $args): bool {
        if (!$sender instanceof Player) {
            $sender->sendMessage($this->plugin->getMessage("player_only"));
            return false;
        }

        if (!isset($args[1])) {
            $sender->sendMessage("Usage: /tradenpcadmin create <nom> [nom_affiché] [skin_type]");
            $sender->sendMessage("Types de skin: human, villager, zombie, player:<nom_joueur>");
            return false;
        }

        $npcId = strtolower($args[1]);
        
        $skinType = "human";
        $nameParts = [];
        
        for ($i = 2; $i < count($args); $i++) {
            if (str_starts_with($args[$i], "player:") || in_array(strtolower($args[$i]), ["human", "villager", "zombie"])) {
                $skinType = $args[$i];
            } else {
                $nameParts[] = $args[$i];
            }
        }
        
        $npcName = !empty($nameParts) ? implode(" ", $nameParts) : $npcId;

        if ($this->plugin->getNPCManager()->npcExists($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_exists", ["npc" => $npcId]));
            return false;
        }

        if ($this->plugin->getNPCManager()->createNPC($npcId, $npcName, $sender, $skinType)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_created", ["npc" => $npcId]));
            return true;
        }

        return false;
    }

    private function handleDelete(CommandSender $sender, array $args): bool {
        if (!isset($args[1])) {
            $sender->sendMessage("Usage: /tradenpcadmin delete <npc>");
            return false;
        }

        $npcId = strtolower($args[1]);

        if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_not_found", ["npc" => $npcId]));
            return false;
        }

        if ($this->plugin->getNPCManager()->deleteNPC($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_deleted", ["npc" => $npcId]));
            return true;
        }

        return false;
    }

    private function handleAddTrade(CommandSender $sender, array $args): bool {
        if (count($args) < 6) {
            $sender->sendMessage("Usage: /tradenpcadmin addtrade <npc> <give_item> <give_amount> <receive_item> <receive_amount> [price]");
            return false;
        }

        $npcId = strtolower($args[1]);
        if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_not_found", ["npc" => $npcId]));
            return false;
        }

        $giveItem = $args[2];
        $giveAmount = (int)$args[3];
        $receiveItem = $args[4];
        $receiveAmount = (int)$args[5];
        $price = isset($args[6]) ? (float)$args[6] : 0;

        if ($giveAmount <= 0 || $receiveAmount <= 0) {
            $sender->sendMessage("Les quantités doivent être supérieures à 0.");
            return false;
        }

        $trade = [
            "give" => [
                "item" => $giveItem,
                "amount" => $giveAmount
            ],
            "receive" => [
                "item" => $receiveItem,
                "amount" => $receiveAmount
            ],
            "price" => $price
        ];

        $tradeId = $this->plugin->getTradeManager()->addTrade($npcId, $trade);
        if ($tradeId > 0) {
            $sender->sendMessage($this->plugin->getMessage("admin_trade_added", ["id" => $tradeId]));
            return true;
        }

        return false;
    }

    private function handleRemoveTrade(CommandSender $sender, array $args): bool {
        if (count($args) < 3) {
            $sender->sendMessage("Usage: /tradenpcadmin removetrade <npc> <trade_id>");
            return false;
        }

        $npcId = strtolower($args[1]);
        $tradeId = (int)$args[2];

        if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_not_found", ["npc" => $npcId]));
            return false;
        }

        if ($this->plugin->getTradeManager()->removeTrade($npcId, $tradeId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_trade_removed"));
            return true;
        }

        $sender->sendMessage($this->plugin->getMessage("admin_trade_not_found", ["id" => $tradeId]));
        return false;
    }

    private function handleList(CommandSender $sender, array $args): bool {
        if (isset($args[1])) {
            $npcId = strtolower($args[1]);
            if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
                $sender->sendMessage($this->plugin->getMessage("admin_npc_not_found", ["npc" => $npcId]));
                return false;
            }

            $npcName = $this->plugin->getNPCManager()->getNPCName($npcId);
            $trades = $this->plugin->getTradeManager()->getNPCTrades($npcId);

            $sender->sendMessage("§6=== Trades de $npcName ($npcId) ===");
            if (empty($trades)) {
                $sender->sendMessage("§7Aucun trade configuré.");
            } else {
                foreach ($trades as $trade) {
                    $id = $trade["id"] ?? 0;
                    $giveItem = $trade["give"]["item"] ?? "?";
                    $giveAmount = $trade["give"]["amount"] ?? 0;
                    $receiveItem = $trade["receive"]["item"] ?? "?";
                    $receiveAmount = $trade["receive"]["amount"] ?? 0;
                    $give = "$giveItem x$giveAmount";
                    $receive = "$receiveItem x$receiveAmount";
                    $price = $trade["price"] ?? 0;
                    $priceText = $price > 0 ? " §7($" . number_format($price, 2) . ")" : "";
                    $sender->sendMessage("§eID $id: §c$give §7→ §a$receive$priceText");
                }
            }
        } else {
            $npcs = $this->plugin->getNPCManager()->getAllNPCs();
            $sender->sendMessage("§6=== NPCs de Trading ===");
            if (empty($npcs)) {
                $sender->sendMessage("§7Aucun NPC configuré.");
            } else {
                foreach ($npcs as $npcId) {
                    $npcName = $this->plugin->getNPCManager()->getNPCName($npcId);
                    $tradeCount = count($this->plugin->getTradeManager()->getNPCTrades($npcId));
                    $sender->sendMessage("§e$npcName §7($npcId) - §b$tradeCount trade(s)");
                }
            }
        }
        
        return true;
    }

    private function handleReload(CommandSender $sender): bool {
        $this->plugin->reloadConfig();
        $this->plugin->getTradesConfig()->reload();
        $this->plugin->getNPCsConfig()->reload();
        
        $this->plugin->getNPCManager()->reloadAll();
        
        $sender->sendMessage($this->plugin->getMessage("admin_reload"));
        return true;
    }

    private function handleSetName(CommandSender $sender, array $args): bool {
        if (count($args) < 3) {
            $sender->sendMessage("Usage: /tradenpcadmin setname <npc> <nom>");
            return false;
        }

        $npcId = strtolower($args[1]);
        $name = implode(" ", array_slice($args, 2));

        if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_not_found", ["npc" => $npcId]));
            return false;
        }

        if ($this->plugin->getNPCManager()->setNPCName($npcId, $name)) {
            $sender->sendMessage($this->plugin->getMessage("admin_name_set", ["name" => $name]));
            return true;
        }

        return false;
    }

    private function handleSetSkin(CommandSender $sender, array $args): bool {
        if (count($args) < 3) {
            $sender->sendMessage("Usage: /tradenpcadmin setskin <npc> <skin_type>");
            $sender->sendMessage("Types de skin disponibles: human, villager, zombie, player:<nom_joueur>");
            return false;
        }

        $npcId = strtolower($args[1]);
        $skinType = $args[2];

        if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_not_found", ["npc" => $npcId]));
            return false;
        }

        $validTypes = ["human", "villager", "zombie"];
        if (!in_array(strtolower($skinType), $validTypes) && !str_starts_with($skinType, "player:")) {
            $sender->sendMessage("§cType de skin invalide !");
            $sender->sendMessage("Types disponibles: human, villager, zombie, player:<nom_joueur>");
            return false;
        }

        if ($this->plugin->getNPCManager()->setNPCSkin($npcId, $skinType)) {
            $sender->sendMessage("§aSkin du NPC '$npcId' changé en '$skinType' avec succès !");
            return true;
        }

        $sender->sendMessage("§cErreur lors du changement de skin du NPC.");
        return false;
    }

    private function handleSpawn(CommandSender $sender, array $args): bool {
        if (!isset($args[1])) {
            $sender->sendMessage("Usage: /tradenpcadmin spawn <npc>");
            return false;
        }

        $npcId = strtolower($args[1]);

        if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
            $sender->sendMessage($this->plugin->getMessage("admin_npc_not_found", ["npc" => $npcId]));
            return false;
        }

        if ($this->plugin->getNPCManager()->spawnNPC($npcId)) {
            $sender->sendMessage("§aNPC '$npcId' respawné avec succès !");
            return true;
        }

        $sender->sendMessage("§cErreur lors du respawn du NPC. Vérifiez que le monde est chargé.");
        return false;
    }
}
