<?php

namespace App;

use RuntimeException;
use Throwable;

class WizardController
{
    private ApiRepository $repository;
    private View $view;
    private array $steps = [
        1 => '基础信息',
        2 => '请求参数',
        3 => '响应示例',
        4 => '发布设置',
    ];

    public function __construct(ApiRepository $repository, View $view)
    {
        $this->repository = $repository;
        $this->view = $view;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public function handleGet(): string
    {
        $step = $_GET['step'] ?? '1';

        if ($step === 'complete') {
            return $this->renderCompletion();
        }

        $stepNumber = $this->normaliseStepNumber($step);

        return $this->renderStep($stepNumber);
    }

    public function handlePost(): ?string
    {
        $stepNumber = $this->normaliseStepNumber($_POST['step'] ?? 1);

        if (isset($_POST['save_draft'])) {
            $data = $this->normaliseStepData($stepNumber, $_POST);
            $this->storeStepData($stepNumber, $data);

            try {
                $apiId = $this->saveDraft();
                $_SESSION['wizard']['api_id'] = $apiId;
                $this->setFlash('success', '草稿已保存。');
                $this->redirect($stepNumber);
            } catch (Throwable $exception) {
                $this->setFlash('error', '保存草稿失败：' . $exception->getMessage());
                return $this->renderStep($stepNumber);
            }
        }

        [$data, $errors] = $this->validateStep($stepNumber, $_POST);
        $this->storeStepData($stepNumber, $data);

        if (!empty($errors)) {
            return $this->renderStep($stepNumber, $errors);
        }

        if ($stepNumber < 4) {
            $this->redirect($stepNumber + 1);
            return null;
        }

        try {
            $apiId = $this->completeWizard();
            $this->clearWizardState();
            $this->setFlash('success', 'API 接口已发布。');
            $this->redirect('complete', ['id' => $apiId]);
        } catch (Throwable $exception) {
            return $this->renderStep(4, ['general' => '发布失败：' . $exception->getMessage()]);
        }

        return null;
    }

    private function renderStep(int $step, array $errors = []): string
    {
        $wizardData = $this->getWizardData();
        if ($step === 2 && empty($wizardData['parameters'])) {
            $wizardData['parameters'] = [[
                'name' => '',
                'type' => '',
                'required' => false,
                'description' => '',
                'example' => '',
            ]];
        }

        $flash = $this->getFlash();

        $content = $this->view->render('wizard', [
            'steps' => $this->steps,
            'currentStep' => $step,
            'wizardData' => $wizardData,
            'errors' => $errors,
            'flash' => $flash,
        ]);

        return $this->view->render('layout', [
            'title' => 'D4 API 管理四步向导',
            'content' => $content,
            'flash' => $flash,
        ]);
    }

    private function renderCompletion(): string
    {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $flash = $this->getFlash();

        if ($id <= 0) {
            $this->setFlash('error', '找不到指定的 API 记录。');
            $this->redirect(1);
        }

        $record = $this->repository->find($id);
        if (!$record) {
            $this->setFlash('error', '找不到指定的 API 记录。');
            $this->redirect(1);
        }

        $content = $this->view->render('complete', [
            'record' => $record,
            'steps' => $this->steps,
        ]);

        return $this->view->render('layout', [
            'title' => 'API 向导完成',
            'content' => $content,
            'flash' => $flash,
        ]);
    }

    private function validateStep(int $step, array $input): array
    {
        $errors = [];
        $data = $this->normaliseStepData($step, $input);

        switch ($step) {
            case 1:
                if ($data['name'] === '') {
                    $errors['name'] = '请输入 API 名称。';
                }
                if ($data['version'] === '') {
                    $errors['version'] = '请输入版本信息。';
                }
                if ($data['endpoint'] === '') {
                    $errors['endpoint'] = '请输入接口地址。';
                } elseif (strncmp($data['endpoint'], '/', 1) !== 0) {
                    $errors['endpoint'] = '接口地址必须以 / 开头。';
                }
                $validMethods = ['GET', 'POST', 'PUT', 'DELETE'];
                if ($data['method'] === '') {
                    $errors['method'] = '请选择请求方法。';
                } elseif (!in_array($data['method'], $validMethods, true)) {
                    $errors['method'] = '请求方法无效。';
                }
                break;
            case 2:
                $parameterErrors = $this->validateParameters($data);
                if (!empty($parameterErrors)) {
                    $errors['parameters'] = $parameterErrors;
                }
                break;
            case 3:
                $response = $data['response_example'] ?? '';
                if ($response === '') {
                    $errors['response_example'] = '请输入响应示例。';
                } else {
                    json_decode($response);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $errors['response_example'] = '响应示例必须是有效的 JSON。';
                    }
                }
                break;
            case 4:
                $environment = $data['environment'] ?? '';
                $allowedEnvironments = ['dev', 'staging', 'production'];
                if ($environment === '') {
                    $errors['environment'] = '请选择发布环境。';
                } elseif (!in_array($environment, $allowedEnvironments, true)) {
                    $errors['environment'] = '发布环境无效。';
                }
                break;
        }

        return [$data, $errors];
    }

    private function validateParameters(array $parameters): array
    {
        $errors = [];

        foreach ($parameters as $index => $parameter) {
            if ($this->isParameterEmpty($parameter)) {
                continue;
            }

            if (($parameter['name'] ?? '') === '') {
                $errors[$index]['name'] = '请输入参数名称。';
            }

            $validTypes = ['string', 'integer', 'float', 'boolean', 'date'];
            $type = $parameter['type'] ?? '';
            if ($type === '') {
                $errors[$index]['type'] = '请选择参数类型。';
            } elseif (!in_array($type, $validTypes, true)) {
                $errors[$index]['type'] = '参数类型无效。';
            }
        }

        return $errors;
    }

    private function normaliseStepData(int $step, array $input): array
    {
        switch ($step) {
            case 1:
                return [
                    'name' => trim($input['name'] ?? ''),
                    'version' => trim($input['version'] ?? ''),
                    'description' => trim($input['description'] ?? ''),
                    'endpoint' => trim($input['endpoint'] ?? ''),
                    'method' => trim($input['method'] ?? ''),
                ];
            case 2:
                return $this->normaliseParameters($input['parameters'] ?? []);
            case 3:
                return [
                    'response_example' => trim($input['response_example'] ?? ''),
                ];
            case 4:
                return [
                    'environment' => trim($input['environment'] ?? ''),
                    'notes' => trim($input['notes'] ?? ''),
                ];
            default:
                return [];
        }
    }

    private function normaliseParameters(array $input): array
    {
        if (!is_array($input)) {
            return [];
        }

        $normalised = [];

        foreach ($input as $row) {
            if (!is_array($row)) {
                continue;
            }

            $normalised[] = [
                'name' => trim($row['name'] ?? ''),
                'type' => trim($row['type'] ?? ''),
                'required' => !empty($row['required']),
                'description' => trim($row['description'] ?? ''),
                'example' => trim($row['example'] ?? ''),
            ];
        }

        return $normalised;
    }

    private function storeStepData(int $step, array $data): void
    {
        switch ($step) {
            case 1:
                $_SESSION['wizard']['basic'] = $data;
                break;
            case 2:
                $_SESSION['wizard']['parameters'] = $data;
                break;
            case 3:
                $_SESSION['wizard']['response_example'] = $data['response_example'] ?? '';
                break;
            case 4:
                $_SESSION['wizard']['publish'] = $data;
                break;
        }
    }

    private function saveDraft(): int
    {
        $data = $this->collectWizardData();
        $apiId = $_SESSION['wizard']['api_id'] ?? null;

        return $this->repository->saveDraft($data, $apiId);
    }

    private function completeWizard(): int
    {
        $data = $this->collectWizardData();

        if (empty($data['basic']['name'] ?? '')) {
            throw new RuntimeException('基础信息不完整，请返回第一步填写。');
        }

        if (empty($data['response_example'])) {
            throw new RuntimeException('请填写响应示例。');
        }

        if (empty($data['publish']['environment'] ?? '')) {
            throw new RuntimeException('请选择发布环境。');
        }

        $apiId = $_SESSION['wizard']['api_id'] ?? null;

        return $this->repository->publish($data, $apiId);
    }

    private function collectWizardData(): array
    {
        return [
            'basic' => $_SESSION['wizard']['basic'] ?? [],
            'parameters' => $_SESSION['wizard']['parameters'] ?? [],
            'response_example' => $_SESSION['wizard']['response_example'] ?? '',
            'publish' => $_SESSION['wizard']['publish'] ?? [],
        ];
    }

    private function clearWizardState(): void
    {
        unset($_SESSION['wizard']);
    }

    private function getWizardData(): array
    {
        return [
            'basic' => $_SESSION['wizard']['basic'] ?? [],
            'parameters' => $_SESSION['wizard']['parameters'] ?? [],
            'response_example' => $_SESSION['wizard']['response_example'] ?? '',
            'publish' => $_SESSION['wizard']['publish'] ?? [],
            'api_id' => $_SESSION['wizard']['api_id'] ?? null,
        ];
    }

    private function getFlash(): ?array
    {
        if (!isset($_SESSION['flash'])) {
            return null;
        }

        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        return $flash;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    private function redirect($step, array $params = []): void
    {
        $params['step'] = $step;
        $query = http_build_query($params);
        header('Location: /?' . $query);
        exit;
    }

    private function normaliseStepNumber($step): int
    {
        $step = (int)$step;
        if ($step < 1 || $step > 4) {
            return 1;
        }

        return $step;
    }

    private function isParameterEmpty(array $parameter): bool
    {
        return ($parameter['name'] ?? '') === ''
            && ($parameter['type'] ?? '') === ''
            && ($parameter['description'] ?? '') === ''
            && ($parameter['example'] ?? '') === ''
            && empty($parameter['required']);
    }
}
