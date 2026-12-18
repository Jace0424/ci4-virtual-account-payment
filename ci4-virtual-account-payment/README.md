# 가상계좌 결제 연동 예제 (CodeIgniter 4)

[![tests](https://github.com/Jace0424/ci4-virtual-account-payment/actions/workflows/tests.yml/badge.svg)](https://github.com/Jace0424/ci4-virtual-account-payment/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4.7-EF4223?logo=codeigniter&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-blue)

가상계좌 결제의 **발급 → 입금 통보(웹훅) → 취소 → 환불** 전체 흐름을 CodeIgniter 4 REST API로 구현한 예제입니다.
실무에서 결제 연동을 할 때 실제로 문제가 되는 부분인 **중복 요청, 웹훅 재전송, 동시성, 은행 장애**를 어떻게 다루는지 보여 주는 데 초점을 맞췄습니다.

> 회사 코드가 아닌 개인 학습/포트폴리오용 코드입니다. 은행 API는 실제 연동사가 아닌 **모의 은행(Mock Bank)** 으로 대체했고, 은행 이름과 키는 모두 가짜입니다.

## 핵심 포인트

| 주제 | 구현 방법 | 관련 코드 |
| --- | --- | --- |
| 상태 머신 | PHP 8.1 `enum` 에 허용 전이를 정의하고, 모든 상태 변경이 이를 거치게 함 | `app/Domain/Enums` |
| API 멱등성 | `Idempotency-Key` 헤더 + DB 유니크 키로 선점, 응답 저장 후 재요청 시 그대로 반환 | `app/Filters/IdempotencyFilter.php` |
| 웹훅 중복 차단 | `event_id` 유니크 키 + `INSERT IGNORE` 로 같은 이벤트는 한 번만 처리 | `app/Services/DepositWebhookService.php` |
| 웹훅 위변조 방지 | HMAC-SHA256 서명 + 타임스탬프 허용 오차(재전송 공격 방지) + `hash_equals` | `app/Libraries/Bank/WebhookSigner.php` |
| 동시성 제어 | `version` 컬럼 낙관적 잠금. 늦게 온 쓰기는 `409 CONCURRENCY_CONFLICT` | `app/Repositories/*Repository.php` |
| 은행 장애 대응 | 환불 금액을 먼저 선점 → 은행 호출 → 실패 시 보상(rollback) 처리 | `PaymentService::refund()` |
| 고아 계좌 방지 | 발급 경합에서 진 요청은 은행에 만든 계좌를 즉시 닫음 | `PaymentService::issueVirtualAccount()` |
| 계층 구조 | Controller → Service → Repository, 은행은 인터페이스로 분리 | `app/Config/Services.php` |
| 테스트 | 단위 + 기능 테스트 47개, SQLite / MySQL 양쪽에서 GitHub Actions 로 실행 | `tests/` |

## 아키텍처

```mermaid
flowchart LR
    Client[클라이언트<br/>쇼핑몰 프론트] -->|REST + Idempotency-Key| F[IdempotencyFilter]
    F --> C[Controllers<br/>Order / Payment]
    Bank[(모의 은행)] -->|입금 웹훅<br/>HMAC 서명| W[WebhookController]

    subgraph App[CodeIgniter 4]
        C --> S1[OrderService]
        C --> S2[PaymentService]
        W --> S3[DepositWebhookService]
        S2 --> G[[BankGatewayInterface]]
        S1 & S2 & S3 --> R[Repositories<br/>낙관적 잠금 · 상태 머신]
    end

    G -.구현.-> M[MockBankGateway]
    M -.-> Bank
    R --> DB[(MySQL / SQLite)]
```

```
app/
├── Commands/ExpirePayments.php        # php spark payments:expire (입금 기한 만료 배치)
├── Config/
│   ├── Payment.php                    # 웹훅 비밀키, 입금 기한, 은행 목록
│   ├── Routes.php
│   └── Services.php                   # 의존성 조립 (은행 구현체 교체 지점)
├── Controllers/
│   ├── BaseApiController.php          # 공통 응답 형식, 도메인 예외 → HTTP 상태 변환
│   ├── Api/V1/                        # Order / Payment / Webhook
│   └── MockBank/SimulatorController.php
├── Domain/
│   ├── Enums/                         # OrderStatus, PaymentStatus (상태 머신)
│   └── Exceptions/                    # 오류 코드와 HTTP 상태를 가진 도메인 예외
├── Filters/IdempotencyFilter.php
├── Libraries/Bank/                    # 은행 인터페이스, 모의 구현, 웹훅 서명
├── Repositories/                      # DB 접근 + 낙관적 잠금
├── Services/                          # 비즈니스 로직
└── Database/Migrations/
```

## 결제 흐름

```mermaid
sequenceDiagram
    autonumber
    participant C as 클라이언트
    participant A as 결제 API
    participant B as 모의 은행
    participant DB as DB

    C->>A: POST /orders (Idempotency-Key)
    A->>DB: 주문 저장 (PENDING)
    C->>A: POST /orders/{no}/virtual-account
    A->>B: 가상계좌 발급 요청
    B-->>A: 계좌번호, payment_key
    A->>DB: 결제 저장 (ISSUED), 주문 → AWAITING_DEPOSIT
    Note over C,B: 고객이 계좌로 입금
    B->>A: POST /webhooks/bank/deposit (서명)
    A->>A: 서명·타임스탬프 검증
    A->>DB: event_id 기록 (중복이면 여기서 종료)
    A->>DB: 금액 확인 → 결제 DEPOSITED, 주문 PAID
    A-->>B: 200 OK (재전송 중단)
    C->>A: POST /orders/{no}/refunds
    A->>DB: 환불 금액 선점 (version 검사)
    A->>B: 환불 요청
    alt 은행 실패
        A->>DB: 선점 되돌림 (보상)
        A-->>C: 502 BANK_GATEWAY_ERROR
    else 성공
        A->>DB: 환불 내역 저장
        A-->>C: 201
    end
```

## 상태 머신

```mermaid
stateDiagram-v2
    [*] --> PENDING: 주문 생성
    PENDING --> AWAITING_DEPOSIT: 가상계좌 발급
    PENDING --> CANCELLED: 취소
    AWAITING_DEPOSIT --> PAID: 입금 웹훅
    AWAITING_DEPOSIT --> CANCELLED: 입금 전 취소
    AWAITING_DEPOSIT --> EXPIRED: 입금 기한 초과
    PAID --> PARTIALLY_REFUNDED: 부분 환불
    PARTIALLY_REFUNDED --> PARTIALLY_REFUNDED: 추가 부분 환불
    PAID --> REFUNDED: 전액 환불
    PARTIALLY_REFUNDED --> REFUNDED: 남은 금액 환불
    CANCELLED --> [*]
    EXPIRED --> [*]
    REFUNDED --> [*]
```

위는 주문 상태이고, 결제(가상계좌) 상태는 `ISSUED → DEPOSITED → PARTIALLY_REFUNDED → REFUNDED` (또는 `CANCELLED`, `EXPIRED`)로 짝을 이룹니다.
허용되지 않은 전이(예: 입금 후 취소, 만료 후 입금)는 `409 INVALID_STATE_TRANSITION` 으로 거절됩니다.

## 실행 방법

### 1) 로컬 (PHP 8.2+, Composer, 별도 DB 설치 없음)

기본 DB는 SQLite(`writable/database.db`)라서 바로 실행할 수 있습니다.

```bash
git clone https://github.com/Jace0424/ci4-virtual-account-payment.git
cd ci4-virtual-account-payment
composer install
cp env .env
sed -i.bak 's/# CI_ENVIRONMENT = production/CI_ENVIRONMENT = development/' .env

php spark migrate
php spark serve            # http://localhost:8080
```

다른 터미널에서 전체 흐름을 한 번에 돌려 볼 수 있습니다.

```bash
./scripts/demo.sh
```

```
1) 주문 생성
   order_no = ORD20261218132051550C3B
2) 가상계좌 발급
   샘플은행 922-4223-644119 (payment_key = pk_fb7d57274067f98c19ed4c3c)
3) 고객 입금 (모의 은행 → 서명된 웹훅)
PROCESSED
   같은 웹훅 재전송 →
DUPLICATE
4) 9,000원 부분 환불
PARTIALLY_REFUNDED
```

### 2) Docker (PHP 8.3 + MySQL 8.4)

```bash
docker compose up --build   # http://localhost:8080
./scripts/demo.sh
```

### 3) 테스트

```bash
composer test
```

MySQL로 테스트하려면 `database.tests.*` 환경 변수를 넘기면 됩니다. (`.github/workflows/tests.yml` 참고)

### 4) 입금 기한 만료 배치

```bash
php spark payments:expire
# cron 예시: * * * * * cd /path/to/app && php spark payments:expire
```

## API

모든 응답은 같은 형식입니다.

```jsonc
// 성공
{ "success": true, "data": { ... } }
// 실패
{ "success": false, "error": { "code": "INVALID_STATE_TRANSITION", "message": "...", "details": { ... } } }
```

| 메서드 | 경로 | 설명 | 멱등성 키 |
| --- | --- | --- | --- |
| POST | `/api/v1/orders` | 주문 생성 | 필수 |
| GET | `/api/v1/orders/{orderNo}` | 주문, 가상계좌, 환불 내역 조회 | - |
| POST | `/api/v1/orders/{orderNo}/virtual-account` | 가상계좌 발급 | 필수 |
| POST | `/api/v1/orders/{orderNo}/cancel` | 입금 전 취소 | 필수 |
| POST | `/api/v1/orders/{orderNo}/refunds` | 전액/부분 환불 | 필수 |
| POST | `/api/v1/webhooks/bank/deposit` | 은행 입금 통보 (HMAC 서명) | - |
| POST | `/mock-bank/deposits` | (개발용) 모의 입금 → 서명된 웹훅 전달 | - |

요청 예시는 [`docs/api.http`](docs/api.http) 에 있습니다. (VS Code REST Client, JetBrains HTTP Client)

### 가상계좌 발급

```bash
curl -X POST http://localhost:8080/api/v1/orders/ORD.../virtual-account \
  -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: 7f1c2e4a-...' \
  -d '{"bank_code": "S01", "depositor_name": "홍길동"}'
```

```json
{
  "success": true,
  "data": {
    "payment": {
      "payment_key": "pk_62f773ddbc29dee21654f3a5",
      "status": "ISSUED",
      "bank_name": "샘플은행",
      "account_number": "948-5066-285540",
      "amount": 39000,
      "due_at": "2026-12-21 13:17:45"
    }
  }
}
```

### 입금 웹훅 규격 (은행 → 서버)

```
POST /api/v1/webhooks/bank/deposit
X-Bank-Timestamp: 1797567465
X-Bank-Signature: hex(HMAC-SHA256(secret, "{timestamp}.{raw body}"))

{"event_id":"evt_...","event_type":"DEPOSIT_COMPLETED","payment_key":"pk_...","amount":39000,"deposited_at":"2026-12-18T13:17:45+09:00"}
```

| 상황 | 응답 | 은행 재전송 |
| --- | --- | --- |
| 정상 처리 | `200` `PROCESSED` | 멈춤 |
| 이미 처리한 event_id | `200` `DUPLICATE` | 멈춤 |
| 금액 불일치 | `200` `AMOUNT_MISMATCH` (상태 변경 없음, 기록만) | 멈춤 |
| 취소/만료된 계좌에 입금, 모르는 계좌 | `200` `IGNORED` (수동 확인 대상으로 로그) | 멈춤 |
| 서명 오류, 오래된 타임스탬프 | `401` | 계속 |
| 본문 형식 오류 | `400` | 계속 |
| 동시성 충돌 | `409` (트랜잭션 롤백) | 계속 → 다음 시도에 처리 |

### 멱등성 키 동작

| 상황 | 결과 |
| --- | --- |
| 처음 보는 키 | 처리 후 응답 저장 |
| 같은 키 + 같은 본문 | 저장된 응답을 그대로 반환, `Idempotent-Replayed: true` 헤더 |
| 같은 키 + 다른 본문 | `422 IDEMPOTENCY_CONFLICT` |
| 같은 키가 아직 처리 중 | `409 REQUEST_IN_PROGRESS` |
| 5xx, 408, 409, 429 응답 | 저장하지 않고 키를 풀어 줌 → 같은 키로 재시도 가능 |

키는 `HTTP 메서드 + 경로` 단위로 구분되므로, 다른 API에 같은 키를 써도 충돌하지 않습니다.

## 설계 메모

**외부 호출은 트랜잭션 밖에서.** 은행 API는 느리거나 타임아웃이 날 수 있어서, DB 트랜잭션 안에서 호출하면 잠금이 길어집니다. 그래서 은행 호출과 DB 반영을 나누고, 그 사이에서 실패하면 보상 처리를 합니다.

**환불은 "선점 → 호출 → 확정/되돌림".** 환불 금액을 먼저 DB에 반영(version 검사)해 두면, 동시에 두 환불 요청이 와도 하나는 충돌로 막혀 환불 가능 금액을 넘길 수 없습니다. 은행이 실패하면 선점한 금액을 되돌리고, 멱등성 키도 풀어 주므로 클라이언트는 같은 키로 안전하게 재시도할 수 있습니다.

**웹훅은 "받았다"와 "처리했다"를 한 트랜잭션으로.** 이벤트 기록과 상태 변경이 같은 트랜잭션이라, 처리 중 오류가 나면 이벤트 기록도 사라지고 은행의 다음 재전송 때 다시 처리됩니다.

**입금과 만료 배치의 경합.** 만료 배치와 입금 웹훅이 거의 동시에 같은 결제를 바꾸려 하면 낙관적 잠금으로 한쪽만 성공합니다. 배치는 충돌한 건을 건너뛰므로 입금이 우선됩니다.

**운영에서 더 할 일 (이 예제의 범위 밖).**
- 오래된 `PROCESSING` 멱등성 키 정리(TTL), 멱등성 키 테이블 파티셔닝
- 은행 거래 내역과의 일 단위 대사(reconciliation) 배치
- 웹훅 처리를 큐로 넘겨 응답 시간 단축
- 환불 계좌 번호 암호화 저장 (이 예제는 마스킹만 함)
- 실제 연동사 구현체(`BankGatewayInterface`) 추가와 HTTP 재시도/서킷 브레이커

## 기술 스택

PHP 8.2+ (readonly class, enum, named arguments) · CodeIgniter 4.7 · MySQL 8 / SQLite · PHPUnit 10 · Docker Compose · GitHub Actions

## 라이선스

MIT
