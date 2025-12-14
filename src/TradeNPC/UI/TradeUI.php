<?php

namespace TradeNPC\UI;

use TradeNPC\TradeNPC;
use pocketmine\player\Player;
use pocketmine\form\Form;
use pocketmine\item\StringToItemParser;

class TradeUI {

    private TradeNPC $plugin;

    public function __construct(TradeNPC $plugin) {
        $this->plugin = $plugin;
    }
    public function replacePlaceholders(string $text, array $placeholders): string {
        foreach ($placeholders as $key => $value) {
            $text = str_replace("{" . $key . "}", (string)$value, $text);
        }
        return $text;
    }

    public function getUIConfig(string $path, string $default = ""): string {
        return $this->plugin->getConfig()->getNested("ui." . $path, $default);
    }

    public function openTradingWindow(Player $player, string $npcId): void {
        $npc = $this->plugin->getNPCManager()->getSpawnedNPC($npcId);
        if ($npc === null) {
            $player->sendMessage($this->plugin->getMessage("trade_npc_not_found"));
            return;
        }

        $this->sendTradeMenu($player, $npcId);
    }


    public function sendTradeMenu(Player $player, string $npcId): void {
        $npcData = $this->plugin->getTradeManager()->getNPCData($npcId);
        if ($npcData === null) {
            $player->sendMessage($this->plugin->getMessage("trade_npc_not_found"));
            return;
        }

        $npcName = $npcData["name"] ?? "Marchand";
        $trades = $this->plugin->getTradeManager()->getNPCTrades($npcId);

        if (empty($trades)) {
            $player->sendMessage($this->plugin->getMessage("trade_not_available"));
            return;
        }

        $ui = $this;
        $form = new class($npcName, $trades, $npcId, $this->plugin, $ui) implements Form {
            private string $title;
            private array $trades;
            private string $npcId;
            private TradeNPC $plugin;
            private TradeUI $ui;

            public function __construct(string $title, array $trades, string $npcId, TradeNPC $plugin, TradeUI $ui) {
                $this->title = $title;
                $this->trades = $trades;
                $this->npcId = $npcId;
                $this->plugin = $plugin;
                $this->ui = $ui;
            }

            public function jsonSerialize(): array {
                $menuTitle = $this->ui->getUIConfig("menu.title", "§6{npcname}");
                $menuContent = $this->ui->getUIConfig("menu.content", "§7Vous allez faire un échange avec §e{npcname}§7.\n\n");
                $buttonTradeTemplate = $this->ui->getUIConfig("menu.button_trade", "§eTrade x{trade_number}\n§jDonner: §e{give_item} x{give_amount}\n§aRecevoir: §f{receive_item} x{receive_amount}{price_line}");
                $buttonBack = $this->ui->getUIConfig("menu.button_back", "§cRetour");
                $priceLineTemplate = $this->ui->getUIConfig("menu.price_line", "\n§6Prix: §e$" . "{price}");
                
                $title = $this->ui->replacePlaceholders($menuTitle, [
                    "npcname" => $this->title,
                    "npcid" => $this->npcId
                ]);
                
                $content = $this->ui->replacePlaceholders($menuContent, [
                    "npcname" => $this->title,
                    "npcid" => $this->npcId
                ]);
                
                $buttons = [];
                
                foreach ($this->trades as $index => $trade) {
                    $giveItemName = $this->formatItem($trade["give"]["item"] ?? "", $trade["give"]["amount"] ?? 1);
                    $receiveItemName = $this->formatItem($trade["receive"]["item"] ?? "", $trade["receive"]["amount"] ?? 1);
                    $giveAmount = $trade["give"]["amount"] ?? 1;
                    $receiveAmount = $trade["receive"]["amount"] ?? 1;
                    $price = $trade["price"] ?? 0;
                    
                    $priceLine = "";
                    if ($price > 0) {
                        $priceLine = $this->ui->replacePlaceholders($priceLineTemplate, [
                            "price" => number_format($price, 2)
                        ]);
                    }
                    
                    $buttonText = $this->ui->replacePlaceholders($buttonTradeTemplate, [
                        "trade_number" => $index + 1,
                        "give_item" => $giveItemName,
                        "give_amount" => $giveAmount,
                        "receive_item" => $receiveItemName,
                        "receive_amount" => $receiveAmount,
                        "price" => number_format($price, 2),
                        "price_line" => $priceLine
                    ]);
                    
                    $buttons[] = ["text" => $buttonText];
                }
                
                $buttons[] = ["text" => $buttonBack];

                return [
                    "type" => "form",
                    "title" => $title,
                    "content" => $content,
                    "buttons" => $buttons
                ];
            }

            public function handleResponse(Player $player, $data): void {
                if ($data === null) {
                    return;
                }

                if (!is_int($data)) {
                    return;
                }

                if ($data >= count($this->trades)) {
                    return;
                }

                if ($data < 0 || $data >= count($this->trades)) {
                    return;
                }

                $trade = $this->trades[$data];
                $tradeId = $trade["id"] ?? 0;
                
                $ui = new TradeUI($this->plugin);
                $ui->sendConfirmTrade($player, $this->npcId, $tradeId);
            }

            private function formatItem(string $itemString, int $amount): string {
                try {
                    $item = StringToItemParser::getInstance()->parse($itemString);
                    if ($item === null) {
                        return $itemString . " x" . $amount;
                    }
                    return $item->getName() . " x" . $amount;
                } catch (\Exception $e) {
                    return $itemString . " x" . $amount;
                }
            }
        };

        $player->sendForm($form);
    }


    public function sendConfirmTrade(Player $player, string $npcId, int $tradeId): void {
        $trade = $this->plugin->getTradeManager()->getTrade($npcId, $tradeId);
        if ($trade === null) {
            $player->sendMessage($this->plugin->getMessage("trade_not_available"));
            return;
        }

        $giveItemName = $this->formatItem($trade["give"]["item"] ?? "", $trade["give"]["amount"] ?? 1);
        $receiveItemName = $this->formatItem($trade["receive"]["item"] ?? "", $trade["receive"]["amount"] ?? 1);
        $giveAmount = $trade["give"]["amount"] ?? 1;
        $receiveAmount = $trade["receive"]["amount"] ?? 1;
        $price = $trade["price"] ?? 0;

        $confirmTitle = $this->getUIConfig("confirm.title", "§6Confirmer l'échange");
        $confirmContentTemplate = $this->getUIConfig("confirm.content", "§7Details de l'échange:\n§jDonner:\n§f  {give_item} x{give_amount}\n§aRecevoir:\n§f  {receive_item} x{receive_amount}{price_section}\n\n§7Voulez-vous confirmer?");
        $priceSectionTemplate = $this->getUIConfig("confirm.price_section", "\n§6Prix:\n§e  $" . "{price}");
        $buttonConfirm = $this->getUIConfig("confirm.button_confirm", "§aConfirmer\n§7Valider l'échange");
        $buttonCancel = $this->getUIConfig("confirm.button_cancel", "§cRetour");
        
        $priceSection = "";
        if ($price > 0) {
            $priceSection = $this->replacePlaceholders($priceSectionTemplate, [
                "price" => number_format($price, 2)
            ]);
        }
        
        $content = $this->replacePlaceholders($confirmContentTemplate, [
            "give_item" => $giveItemName,
            "give_amount" => $giveAmount,
            "receive_item" => $receiveItemName,
            "receive_amount" => $receiveAmount,
            "price" => number_format($price, 2),
            "price_section" => $priceSection
        ]);

        $form = new class($content, $confirmTitle, $buttonConfirm, $buttonCancel, $npcId, $tradeId, $this->plugin) implements Form {
            private string $content;
            private string $title;
            private string $buttonConfirm;
            private string $buttonCancel;
            private string $npcId;
            private int $tradeId;
            private TradeNPC $plugin;

            public function __construct(string $content, string $title, string $buttonConfirm, string $buttonCancel, string $npcId, int $tradeId, TradeNPC $plugin) {
                $this->content = $content;
                $this->title = $title;
                $this->buttonConfirm = $buttonConfirm;
                $this->buttonCancel = $buttonCancel;
                $this->npcId = $npcId;
                $this->tradeId = $tradeId;
                $this->plugin = $plugin;
            }

            public function jsonSerialize(): array {
                return [
                    "type" => "modal",
                    "title" => $this->title,
                    "content" => $this->content,
                    "button1" => $this->buttonConfirm,
                    "button2" => $this->buttonCancel
                ];
            }

            public function handleResponse(Player $player, $data): void {
                if ($data === null || $data === false) {
                    return;
                }

                if ($data === true) {
                    $this->plugin->getTradeManager()->executeTrade($player, $this->npcId, $this->tradeId);
                }
            }
        };

        $player->sendForm($form);
    }

    private function formatItem(string $itemString, int $amount): string {
        try {
            $item = StringToItemParser::getInstance()->parse($itemString);
            if ($item === null) {
                return $itemString . " x" . $amount;
            }
            
            $name = $item->getName();
            return $name . " x" . $amount;
        } catch (\Exception $e) {
            return $itemString . " x" . $amount;
        }
    }
}
