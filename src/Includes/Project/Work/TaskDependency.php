<?php
namespace ProjectPress\Includes\Project\Work;
if (!defined('ABSPATH')) { exit; }
final class TaskDependency {
    public function __construct(private array $data) {}
    public function get_id(): int { return absint($this->data['id'] ?? 0); }
    public function get_project_id(): int { return absint($this->data['project_id'] ?? 0); }
    public function to_array(): array { return $this->data; }
}
