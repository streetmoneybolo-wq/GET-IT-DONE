# Adds the Loop-Kick watch app (watchOS, SwiftUI) to the Capacitor-generated Xcode project and embeds it in the iPhone app.
# Run on the build machine before pods: `gem install xcodeproj && ruby ios/add-watch-target.rb` (codemagic.yaml does this).
# Idempotent: a project that already has the target is left alone.
require 'xcodeproj'

project_path = File.expand_path('App/App.xcodeproj', __dir__)
project = Xcodeproj::Project.open(project_path)
TEAM = '5Z2J6BL7SP'
WATCH_NAME = 'LoopKickWatch'
WATCH_BUNDLE = 'com.stockmarketloop.app.watchkitapp'

app_target = project.targets.find { |t| t.name == 'App' } or abort('App target not found')
if project.targets.any? { |t| t.name == WATCH_NAME }
  puts "#{WATCH_NAME} already in the project"
  exit 0
end

watch = project.new_target(:application, WATCH_NAME, :watchos, '10.0')
watch.product_type = 'com.apple.product-type.application' # a single-target watchOS app (no legacy extension)

src_dir = File.expand_path(WATCH_NAME, __dir__)
group = project.main_group.new_group(WATCH_NAME, File.join('..', WATCH_NAME))
Dir.glob(File.join(src_dir, '*.swift')).sort.each do |f|
  ref = group.new_file(File.basename(f))
  watch.source_build_phase.add_file_reference(ref)
end
group.new_file('Info.plist')
assets = File.join(src_dir, 'Assets.xcassets')
if Dir.exist?(assets)
  ref = group.new_file('Assets.xcassets')
  watch.resources_build_phase.add_file_reference(ref)
end

watch.build_configurations.each do |c|
  s = c.build_settings
  s['PRODUCT_BUNDLE_IDENTIFIER'] = WATCH_BUNDLE
  s['INFOPLIST_FILE'] = "#{WATCH_NAME}/Info.plist"
  s['GENERATE_INFOPLIST_FILE'] = 'NO'
  s['SWIFT_VERSION'] = '5.0'
  s['WATCHOS_DEPLOYMENT_TARGET'] = '10.0'
  s['SDKROOT'] = 'watchos'
  s['TARGETED_DEVICE_FAMILY'] = '4'
  s['DEVELOPMENT_TEAM'] = TEAM
  s['CODE_SIGN_STYLE'] = 'Automatic'
  s['MARKETING_VERSION'] = '1.0'
  s['CURRENT_PROJECT_VERSION'] = '1'
  s['ASSETCATALOG_COMPILER_APPICON_NAME'] = 'AppIcon'
  s['ENABLE_PREVIEWS'] = 'YES'
  s['LD_RUNPATH_SEARCH_PATHS'] = ['$(inherited)', '@executable_path/Frameworks']
  s['SKIP_INSTALL'] = 'YES'
end

# The iPhone app carries the watch app: Embed Watch Content copies it into Watch/ inside the .app
app_target.add_dependency(watch)
embed = app_target.new_copy_files_build_phase('Embed Watch Content')
embed.dst_subfolder_spec = '16' # products directory
embed.dst_path = '$(CONTENTS_FOLDER_PATH)/Watch'
bf = embed.add_file_reference(watch.product_reference)
bf.settings = { 'ATTRIBUTES' => ['RemoveHeadersOnCopy'] }

project.save
puts "added #{WATCH_NAME} (#{WATCH_BUNDLE}) and embedded it in App"
