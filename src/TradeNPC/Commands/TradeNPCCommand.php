<?php

namespace TradeNPC\Commands;

use TradeNPC\TradeNPC;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class TradeNPCCommand extends Command {

    private TradeNPC $plugin;

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
        parent::__construct("tradenpc", "Ouvrir le menu de trading", "/tradenpc [npc]", ["trade"]);
        $this->setPermission("tradenpc.use");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): bool {
        if (!$sender instanceof Player) {
            $sender->sendMessage($this->plugin->getMessage("player_only"));
            return false;
        }

        if (!$sender->hasPermission("tradenpc.use")) {
            $sender->sendMessage($this->plugin->getMessage("no_permission"));
            return false;
        }

        if (isset($args[0])) {
            $npcId = $args[0];
            if (!$this->plugin->getNPCManager()->npcExists($npcId)) {
                $sender->sendMessage($this->plugin->getMessage("trade_npc_not_found"));
                return false;
            }
            $this->plugin->getUI()->sendTradeMenu($sender, $npcId);
            return true;
        }

        $nearestNPC = $this->plugin->getNPCManager()->findNearestNPC($sender);
        if ($nearestNPC === null) {
            $sender->sendMessage($this->plugin->getMessage("trade_npc_not_found"));
            return false;
        }

        $this->plugin->getUI()->sendTradeMenu($sender, $nearestNPC);
        return true;
    }
}
