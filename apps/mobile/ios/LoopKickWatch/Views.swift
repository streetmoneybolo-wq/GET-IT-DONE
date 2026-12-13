import SwiftUI

private let green = Color(red: 0.10, green: 0.89, blue: 0.49)
private let red = Color(red: 1.0, green: 0.33, blue: 0.44)

/* The open line: who is talking right now, and hold to talk when the phone says this member holds the mic. */
struct LineView: View {
    @EnvironmentObject var store: WatchStore
    @State private var holding = false
    var body: some View {
        VStack(spacing: 10) {
            Text("LOOP-KICK").font(.system(size: 11, weight: .heavy, design: .monospaced)).foregroundStyle(green).kerning(1.5)
            if !store.line.joined {
                Text("Open a group with Chirp on in the StockMarketLoop app and the line comes here.").font(.footnote).multilineTextAlignment(.center).foregroundStyle(.secondary)
            } else if store.line.talking {
                Circle().fill(store.line.speaker == "You" ? green : red).frame(width: 14, height: 14).overlay(Circle().stroke(.white.opacity(0.4), lineWidth: 1)).scaleEffect(1.0)
                Text(store.line.speaker == "You" ? "You are on the line" : "\(store.line.speaker) is talking").font(.headline).multilineTextAlignment(.center)
            } else {
                Text("Line open · quiet").font(.headline).foregroundStyle(.secondary)
            }
            Spacer(minLength: 4)
            if store.line.joined {
                Text(holding ? "TALKING" : "HOLD TO TALK")
                    .font(.system(size: 15, weight: .heavy, design: .rounded))
                    .frame(maxWidth: .infinity, minHeight: 56)
                    .background(holding ? green : Color.white.opacity(0.12), in: RoundedRectangle(cornerRadius: 16))
                    .foregroundStyle(holding ? .black : .white)
                    .gesture(DragGesture(minimumDistance: 0)
                        .onChanged { _ in if !holding { holding = true; store.talk(groupId: store.line.groupId, on: true) } }
                        .onEnded { _ in holding = false; store.talk(groupId: store.line.groupId, on: false) })
                Text(store.phoneReachable ? "through your iPhone" : "iPhone out of reach").font(.caption2).foregroundStyle(.secondary)
            }
        }
        .padding(.horizontal, 8)
        .navigationTitle("Line")
    }
}

/* Pulse: the rhythm, the symbols driving it, and the workout switch that keeps it tapping with the screen off. */
struct PulseView: View {
    @EnvironmentObject var store: WatchStore
    @State private var workout = false
    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 8) {
                HStack { Text("PULSE").font(.system(size: 11, weight: .heavy, design: .monospaced)).foregroundStyle(green).kerning(1.5); Spacer(); Toggle("", isOn: $store.pulseOn).labelsHidden().onChange(of: store.pulseOn) { _ in store.haptics.sync(store.pulses, enabled: store.pulseOn) } }
                if store.pulses.isEmpty {
                    Text("Quiet. Set a danger line on any stock in the app and the wrist tells you when it moves against you.").font(.footnote).foregroundStyle(.secondary)
                } else {
                    ForEach(store.pulses) { p in
                        VStack(alignment: .leading, spacing: 2) {
                            HStack {
                                Text(p.symbol).font(.system(.headline, design: .rounded))
                                Spacer()
                                Text(p.phase == "breach" ? "CROSSED" : p.beat.uppercased()).font(.system(size: 10, weight: .heavy, design: .monospaced)).foregroundStyle(p.phase == "breach" || p.beat == "critical" ? red : (p.beat == "slow" ? green : .orange))
                            }
                            HStack(spacing: 6) {
                                Text(p.price.map { String(format: "%.2f", $0) } ?? "–").font(.system(.footnote, design: .monospaced))
                                Text("line \(String(format: "%.2f", p.danger))").font(.caption2).foregroundStyle(.secondary)
                                Spacer()
                                Text("\(p.bpm) bpm").font(.caption2).foregroundStyle(.secondary)
                            }
                            if let t = p.toLine {
                                GeometryReader { geo in
                                    ZStack(alignment: .leading) {
                                        Capsule().fill(Color.white.opacity(0.12)).frame(height: 4)
                                        Capsule().fill(p.phase == "breach" ? red : (t <= 0.3 ? red : .orange)).frame(width: max(4, geo.size.width * (1 - t)), height: 4)
                                    }
                                }.frame(height: 4)
                            }
                            Button("Mute \(p.symbol)") { store.mute(symbol: p.symbol) }.font(.caption2).buttonStyle(.bordered).tint(.gray)
                        }
                        .padding(8).background(Color.white.opacity(0.06), in: RoundedRectangle(cornerRadius: 10))
                    }
                }
                Toggle(isOn: $workout) { Text("Workout mode").font(.footnote) }
                    .onChange(of: workout) { on in store.haptics.setWorkout(on) }
                Text("Workout mode keeps the beat on your wrist with the screen off. Educational only: nothing here trades.").font(.caption2).foregroundStyle(.secondary)
            }.padding(.horizontal, 6)
        }
        .navigationTitle("Pulse")
    }
}

/* The alert feed: the same alerts the member sees on the site, newest first. */
struct FeedView: View {
    @EnvironmentObject var store: WatchStore
    var body: some View {
        List {
            if store.feed.isEmpty { Text("No alerts yet. Price targets, stops and group alerts land here.").font(.footnote).foregroundStyle(.secondary) }
            ForEach(store.feed) { it in
                VStack(alignment: .leading, spacing: 2) {
                    Text(it.title).font(.footnote.weight(.semibold)).lineLimit(2)
                    if !it.body.isEmpty { Text(it.body).font(.caption2).foregroundStyle(.secondary).lineLimit(3) }
                    Text(it.at, style: .relative).font(.caption2).foregroundStyle(.tertiary)
                }
            }
        }
        .navigationTitle("Alerts")
    }
}
